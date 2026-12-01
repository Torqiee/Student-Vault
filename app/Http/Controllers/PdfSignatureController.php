<?php

namespace App\Http\Controllers;

use App\Models\VaultFile;
use App\Services\Vault\PdfSigningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class PdfSignatureController extends Controller
{
    public function store(Request $request, VaultFile $vaultFile, PdfSigningService $pdfSigningService): RedirectResponse
    {
        abort_unless($vaultFile->user_id === $request->user()->id, 403);
        abort_unless($vaultFile->isPdf(), 422);

        if ($vaultFile->pdfSignature()->exists()) {
            return back()->withErrors(['file' => 'This PDF has already been signed.']);
        }

        try {
            $pdfSigningService->sign($vaultFile, $request->user());
        } catch (RuntimeException $exception) {
            report($exception);

            return back()->withErrors(['file' => 'Unable to sign this PDF securely.']);
        }

        return redirect()->route('vault.show', $vaultFile)->with('success', 'PDF signed successfully.');
    }
}
