<?php

namespace App\Filament\Resources\Finance\TransactionResource\Pages;

use App\Filament\Resources\Finance\TransactionResource;
use App\Models\Transaction;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListTransactions extends ListRecords
{
    protected static string $resource = TransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CSV of the currently filtered/searched rows. Marked as simulated data.
            Action::make('export')->label('Ekspor CSV')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->action(fn (): StreamedResponse => response()->streamDownload(function () {
                    $out = fopen('php://output', 'w');
                    fputcsv($out, ['reference', 'created_at', 'patient_email', 'type', 'description', 'subtotal', 'discount', 'tax_rate', 'tax_amount', 'tax_included', 'total', 'status', 'paid_at', 'gateway', 'is_simulated']);
                    $this->getFilteredSortedTableQuery()->with('patient')->chunk(500, function ($rows) use ($out) {
                        foreach ($rows as $t) {
                            /** @var Transaction $t */
                            fputcsv($out, [$t->reference, $t->created_at, $t->patient?->email, $t->type->value, $t->description, $t->subtotal, $t->discount_amount,
                                $t->tax_rate, $t->tax_amount, $t->tax_included ? 'yes' : 'no', $t->total, $t->status->value, $t->paid_at, $t->gateway, $t->is_simulated ? 'SIMULATED' : 'real']);
                        }
                    });
                    fclose($out);
                }, 'transaksi-simulasi-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv'])),
        ];
    }
}
