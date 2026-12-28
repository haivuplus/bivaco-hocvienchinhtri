<?php

namespace App\Http\Controllers;

use App\Enums\ReceiptReason;
use App\Enums\ReceiptSourceType;
use App\Enums\ReceiptStatus;
use App\Http\Requests\Receipt\CancelStockReceiptRequest;
use App\Http\Requests\Receipt\StoreStockReceiptRequest;
use App\Http\Requests\Receipt\UpdateStockReceiptRequest;
use App\Http\Requests\Receipt\UploadReceiptAttachmentRequest;
use App\Models\ReceiptAttachment;
use App\Models\StockIssue;
use App\Models\StockReceipt;
use App\Services\LookupService;
use App\Services\StockReceiptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockReceiptController extends Controller
{
    public function __construct(
        private StockReceiptService $receiptService,
        private LookupService $lookupService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->only(['search', 'unit_id', 'item_id', 'status', 'from_date', 'to_date']);
        $receipts = $this->receiptService->paginate($filters, $user);
        $lockedReceiptIds = $this->receiptService->getLockedReceiptIds($receipts->getCollection());

        $units = $this->lookupService->selectedUnits($user, old('unit_id'), 'accessible', true, true);
        $oldItemIds = is_array(old('items')) ? array_column(old('items'), 'item_id') : [];
        $items = $this->lookupService->selectedItems($oldItemIds, true, true);
        $transferIssues = $this->lookupService->selectedTransferIssues(old('source_issue_id'), $user);

        $filterUnits = $this->lookupService->selectedUnits($user, $filters['unit_id'] ?? null);
        $filterItems = $this->lookupService->selectedItems(! empty($filters['item_id']) ? [$filters['item_id']] : []);

        $reasons = ReceiptReason::cases();
        $sourceTypes = ReceiptSourceType::cases();
        $statuses = ReceiptStatus::cases();

        return view('warehouse.receipts.index', compact(
            'receipts',
            'lockedReceiptIds',
            'filters',
            'units',
            'items',
            'filterUnits',
            'filterItems',
            'reasons',
            'sourceTypes',
            'statuses',
            'transferIssues'
        ));
    }

    public function store(StoreStockReceiptRequest $request): RedirectResponse
    {
        $receipt = $this->receiptService->create(
            $request->validated(),
            $request->file('attachments', []),
            $request->user()
        );

        return redirect()
            ->route('receipts.show', $receipt)
            ->with('success', __('Receipt :code saved successfully.', ['code' => $receipt->code]));
    }

    public function show(Request $request, StockReceipt $receipt): View
    {
        if (! $request->user()->canAccessUnit($receipt->unit_id)) {
            abort(403);
        }

        $receipt->load([
            'unit:id,code,name,costing_method',
            'sourceIssue:id,code,issue_date,unit_id',
            'sourceIssue.unit:id,name',
            'creator:id,name',
            'updater:id,name',
            'canceller:id,name',
            'items.item:id,code,name,unit_of_measure',
            'attachments.uploader:id,name',
            'histories.actor:id,name',
            'adjustments.creator:id,name',
            'adjustments.approver:id,name',
        ]);

        $isLocked = $this->receiptService->isLockedForDirectEdit($receipt);

        return view('warehouse.receipts.show', compact('receipt', 'isLocked'));
    }

    public function print(Request $request, StockReceipt $receipt): View
    {
        if (! $request->user()->canAccessUnit($receipt->unit_id)) {
            abort(403);
        }

        $receipt->load([
            'unit:id,code,name,unit_group_id,department_id,manager_name,storekeeper_name,department_head_name,costing_method',
            'unit.group:id,name',
            'unit.department:id,name',
            'sourceIssue:id,code,issue_date,unit_id',
            'sourceIssue.unit:id,name',
            'creator:id,name',
            'items.item:id,code,name,unit_of_measure',
        ]);

        $autoPrint = $request->boolean('autoprint');

        return view('warehouse.receipts.print', compact('receipt', 'autoPrint'));
    }

    public function edit(Request $request, StockReceipt $receipt): View|RedirectResponse
    {
        if (! $request->user()->canAccessUnit($receipt->unit_id)) {
            abort(403);
        }

        if ($this->receiptService->isLockedForDirectEdit($receipt)) {
            return redirect()
                ->route('receipts.show', $receipt)
                ->with('error', __('This receipt has already incurred stock issues and cannot be edited directly. Create a receipt adjustment instead.'));
        }

        $receipt->load(['items.item:id,code,name,unit_of_measure', 'attachments']);
        $units = $this->lookupService->selectedUnits($request->user(), old('unit_id', $receipt->unit_id), 'accessible', false, true);
        $itemIds = is_array(old('items'))
            ? array_column(old('items'), 'item_id')
            : $receipt->items->pluck('item_id')->all();
        $items = $this->lookupService->selectedItems($itemIds);
        $reasons = ReceiptReason::cases();
        $sourceTypes = ReceiptSourceType::cases();

        return view('warehouse.receipts.edit', compact('receipt', 'units', 'items', 'reasons', 'sourceTypes'));
    }

    public function update(UpdateStockReceiptRequest $request, StockReceipt $receipt): RedirectResponse
    {
        $updated = $this->receiptService->update(
            $receipt,
            $request->validated(),
            $request->file('attachments', []),
            $request->user()
        );

        return redirect()
            ->route('receipts.show', $updated)
            ->with('success', __('Receipt :code updated successfully.', ['code' => $updated->code]));
    }

    public function cancel(CancelStockReceiptRequest $request, StockReceipt $receipt): RedirectResponse
    {
        $this->receiptService->cancel($receipt, $request->validated('cancel_reason'), $request->user());

        return redirect()
            ->route('receipts.show', $receipt)
            ->with('success', __('Receipt :code cancelled successfully.', ['code' => $receipt->code]));
    }

    public function uploadAttachments(UploadReceiptAttachmentRequest $request, StockReceipt $receipt): RedirectResponse
    {
        $this->receiptService->addAttachments(
            $receipt,
            $request->file('attachments', []),
            $request->user()
        );

        return back()->with('success', __('Source document images uploaded successfully.'));
    }

    public function deleteAttachment(Request $request, StockReceipt $receipt, ReceiptAttachment $attachment): RedirectResponse
    {
        $this->receiptService->removeAttachment($receipt, $attachment, $request->user());

        return back()->with('success', __('Attachment deleted successfully.'));
    }

    public function showAttachment(Request $request, StockReceipt $receipt, ReceiptAttachment $attachment): StreamedResponse
    {
        if (! $request->user()->canAccessUnit($receipt->unit_id) || $attachment->stock_receipt_id !== $receipt->id) {
            abort(403);
        }

        $disk = $attachment->disk ?: 'local';
        if (! Storage::disk($disk)->exists($attachment->file_path)) {
            abort(404);
        }

        return Storage::disk($disk)->response($attachment->file_path, $attachment->original_name, [
            'Content-Disposition' => 'inline; filename="'.addslashes($attachment->original_name).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function lookupSourceIssue(Request $request, StockIssue $issue): JsonResponse
    {
        if ($issue->isCancelled()) {
            return response()->json([
                'error' => true,
                'message' => __('Referenced issue voucher is cancelled.'),
            ], 422);
        }

        $user = $request->user();
        if ($user->unit_id !== null && $issue->destination_unit_id !== null && (int) $issue->destination_unit_id !== (int) $user->unit_id) {
            return response()->json([
                'error' => true,
                'message' => __('You do not have access to this transfer issue voucher.'),
            ], 403);
        }

        $issue->load(['items.item:id,code,name,unit_of_measure']);

        return response()->json([
            'error' => false,
            'data' => [
                'id' => $issue->id,
                'code' => $issue->code,
                'destination_unit_id' => $issue->destination_unit_id,
                'items' => $issue->items->map(fn ($line) => [
                    'item_id' => $line->item_id,
                    'item_text' => $line->item ? "{$line->item->code} — {$line->item->name}" : "#{$line->item_id}",
                    'unit_of_measure' => $line->item?->unit_of_measure ?? '',
                    'qty' => (float) $line->requested_qty,
                    'unit_price' => (float) $line->avg_unit_cost,
                    'vat_rate' => 0,
                ])->values(),
            ],
        ]);
    }
}
