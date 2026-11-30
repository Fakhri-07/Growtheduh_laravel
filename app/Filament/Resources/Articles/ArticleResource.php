<?php

namespace App\Filament\Resources\Articles;

use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Models\Article;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class ArticleResource extends Resource
{
    protected static ?string $model = Article::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'Konten';

    protected static ?string $navigationLabel = 'Artikel';

    protected static ?string $modelLabel = 'artikel';

    protected static ?string $pluralModelLabel = 'artikel';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Grid::make(1)->columnSpan(2)->schema([
                Text::make('Artikel edukatif wajib ditinjau oleh tim GROWTHEDUH sebelum diterbitkan. Hindari klaim ilmiah tanpa sumber dan jangan menjanjikan hasil tertentu.'),
                Section::make()->schema([
                    TextInput::make('title')->label('Judul')->required()->maxLength(200)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (?string $state, Set $set, ?Article $record) => $record ? null : $set('slug', Str::slug((string) $state))),
                    Textarea::make('excerpt')->label('Ringkasan')->maxLength(400)->rows(2)
                        ->helperText('Tampil di kartu artikel dan sebagai deskripsi bawaan.'),
                    MarkdownEditor::make('content')->label('Konten')->required()
                        ->toolbarButtons([['bold', 'italic', 'link'], ['heading', 'blockquote', 'bulletList', 'orderedList'], ['undo', 'redo']])
                        ->helperText('Format Markdown: **tebal**, *miring*, ## subjudul, - daftar, > kutipan.'),
                ]),
                Section::make('SEO')->description('Opsional. Jika kosong, judul dan ringkasan yang digunakan.')->columns(2)->collapsed()->schema([
                    TextInput::make('slug')->label('Slug URL')->required()->alphaDash()->unique(ignoreRecord: true),
                    TextInput::make('seo_title')->label('Judul SEO')->maxLength(120),
                    Textarea::make('seo_description')->label('Deskripsi SEO')->maxLength(300)->rows(2)->columnSpanFull(),
                ]),
            ]),
            Grid::make(1)->columnSpan(1)->schema([
                Section::make('Publikasi')->schema([
                    Select::make('status')->label('Status')->required()->default('draft')->native(false)
                        ->options(['draft' => 'Draf (tidak tampil)', 'published' => 'Terbit']),
                    DateTimePicker::make('published_at')->label('Tanggal terbit')->seconds(false)
                        ->helperText('Kosongkan untuk memakai waktu saat diterbitkan. Tanggal di masa depan = terjadwal.'),
                    Toggle::make('is_featured')->label('Artikel pilihan'),
                    Toggle::make('is_premium')->label('Khusus member Premium')
                        ->helperText('Isi lengkap hanya untuk member Premium dengan manfaat "Materi edukasi eksklusif". Pengunjung lain melihat ringkasan.'),
                ]),
                Section::make('Kategori & penulis')->schema([
                    Select::make('categories')->label('Kategori')->relationship('categories', 'name')->multiple()->preload(),
                    Select::make('author_id')->label('Penulis (anggota tim)')->relationship('author', 'full_name')->preload()
                        ->placeholder('— Bukan anggota tim —'),
                    TextInput::make('author_name')->label('Nama penulis lain')->maxLength(120)
                        ->helperText('Dipakai jika penulis bukan anggota tim. Default: Tim GROWTHEDUH.'),
                ]),
                Section::make('Gambar utama')->schema([
                    FileUpload::make('featured_image_path')->hiddenLabel()->image()
                        ->disk('uploads')->directory('articles')->visibility('public')
                        ->maxSize(4096)->preventFilePathTampering(),
                    TextInput::make('featured_image_alt')->label('Teks alternatif gambar')->maxLength(200),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')->label('Judul')->searchable()->wrap()
                    ->description(fn (Article $r) => $r->categories->pluck('name')->implode(', ') ?: 'Tanpa kategori'),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (Article $r) => match (true) {
                        $r->status === 'draft' => 'Draf',
                        $r->published_at?->isFuture() => 'Terjadwal',
                        default => 'Terbit',
                    })
                    ->color(fn (Article $r) => match (true) {
                        $r->status === 'draft' => 'gray',
                        $r->published_at?->isFuture() => 'warning',
                        default => 'success',
                    }),
                IconColumn::make('is_featured')->label('Pilihan')->boolean(),
                TextColumn::make('published_at')->label('Terbit')->date('j M Y')->sortable(),
                TextColumn::make('updated_at')->label('Diperbarui')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['draft' => 'Draf', 'published' => 'Terbit']),
            ])
            ->recordActions([
                Action::make('lihat')->label('Lihat')->icon(Heroicon::OutlinedEye)
                    ->visible(fn (Article $r) => $r->status === 'published' && $r->published_at?->isPast())
                    ->url(fn (Article $r) => route('articles.show', $r), shouldOpenInNewTab: true),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListArticles::route('/'),
            'create' => CreateArticle::route('/create'),
            'edit' => EditArticle::route('/{record}/edit'),
        ];
    }
}
