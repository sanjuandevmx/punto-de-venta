<?php

namespace App\Http\Controllers;

use App\Models\CfdiPurchaseDraft;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\CfdiPurchaseImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class CfdiPurchaseImportController extends Controller
{
    public function __construct(private readonly CfdiPurchaseImportService $imports) {}

    public function create(): Response
    {
        $this->authorize('purchases.import');

        return Inertia::render('purchases/ImportXml', [
            'maxXmlBytes' => (int) config('cfdi.max_xml_bytes', 2 * 1024 * 1024),
            'companyRfc' => config('pos.company_rfc'),
            'satVerification' => false,
        ]);
    }

    public function process(Request $request): RedirectResponse
    {
        $this->authorize('purchases.import');

        $request->validate([
            'xml' => ['required', 'file', 'max:'.((int) config('cfdi.max_xml_bytes', 2 * 1024 * 1024) / 1024)],
        ]);

        $draft = $this->imports->process($request->file('xml'), $request->user()->id);

        return to_route('purchases.import.review', $draft);
    }

    public function review(Request $request, CfdiPurchaseDraft $draft): Response
    {
        $this->authorize('purchases.import');
        $this->authorizeDraft($request, $draft);

        return Inertia::render('purchases/ImportReview', [
            'draft' => [
                'id' => $draft->id,
                'status' => $draft->status,
                'filename' => $draft->filename,
                'original_xml_hash' => $draft->original_xml_hash,
                'original_payload' => $draft->original_payload,
                'edited_payload' => $draft->edited_payload,
            ],
            'suppliers' => Supplier::where('active', true)->orderBy('name')->get(['id', 'name', 'rfc'])->all(),
            'products' => Product::where('active', true)->orderBy('name')->get(['id', 'name', 'sku', 'barcode', 'unit', 'sat_product_code'])->all(),
            'canCreateProduct' => $request->user()->can('products.create'),
            'canCreateSupplier' => $request->user()->can('purchases.create'),
            'canConfirm' => $request->user()->can('purchases.create'),
            'errors' => $this->imports->validationErrors($draft->edited_payload),
            'prepared_total' => $this->imports->preparedTotal($this->imports->preparedItems($draft->edited_payload)),
            'original_total' => (float) ($draft->edited_payload['total'] ?? 0),
            'sat_verification' => false,
        ]);
    }

    public function update(Request $request, CfdiPurchaseDraft $draft): RedirectResponse
    {
        $this->authorize('purchases.import');
        $this->authorizeDraft($request, $draft);

        $edited = $request->input('edited_payload');

        if (! is_array($edited)) {
            return back()->withErrors(['edited_payload' => 'Datos de edición inválidos.']);
        }

        $this->imports->saveDraft($draft, $edited, $request->user()->id);

        return back();
    }

    public function confirm(Request $request, CfdiPurchaseDraft $draft): SymfonyResponse
    {
        $this->authorize('purchases.create');
        $this->authorizeDraft($request, $draft);

        $purchase = $this->imports->confirm($draft, $request->user()->id, $request->only(['differences_confirmed']));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Compra importada desde CFDI y confirmada.')]);

        return Inertia::location(to_route('purchases.ticket', $purchase));
    }

    public function cancel(Request $request, CfdiPurchaseDraft $draft): RedirectResponse
    {
        $this->authorize('purchases.import');
        $this->authorizeDraft($request, $draft);

        if ($draft->status !== 'confirmed') {
            $draft->update(['status' => 'cancelled']);
        }

        return to_route('purchases.index');
    }

    private function authorizeDraft(Request $request, CfdiPurchaseDraft $draft): void
    {
        abort_unless($draft->user_id === $request->user()->id || $request->user()->can('purchases.update'), 403);
    }
}
