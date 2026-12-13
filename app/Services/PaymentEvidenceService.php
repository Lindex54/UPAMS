<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentEvidenceService
{
    private const DIRECTORY = 'payments/evidence';

    private const DISK = 'local';

    /**
     * Store a validated image in private storage before the payment transaction.
     *
     * @return array{evidence_path: string, evidence_original_name: string, evidence_mime_type: string|null, evidence_size: int}
     */
    public function stage(UploadedFile $image): array
    {
        $path = $image->store(self::DIRECTORY, self::DISK);

        if ($path === false) {
            throw new RuntimeException('The payment evidence image could not be stored.');
        }

        return [
            'evidence_path' => $path,
            'evidence_original_name' => $image->getClientOriginalName(),
            'evidence_mime_type' => $image->getMimeType(),
            'evidence_size' => (int) $image->getSize(),
        ];
    }

    public function discard(?string $path): void
    {
        if ($path !== null) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    public function response(Payment $payment): StreamedResponse
    {
        abort_if($payment->evidence_path === null, 404, 'No evidence image is attached to this payment.');
        abort_unless(Storage::disk(self::DISK)->exists($payment->evidence_path), 404, 'The payment evidence image is no longer available.');

        return Storage::disk(self::DISK)->response(
            $payment->evidence_path,
            $payment->evidence_original_name,
            [
                'Content-Type' => $payment->evidence_mime_type ?? 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }
}
