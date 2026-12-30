<?php

namespace App\Http\Controllers;

use App\Models\DemoFeedback;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DemoFeedbackController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('is-owner');
        $this->ensureDeveloperUnlocked($request);

        $feedbacks = DemoFeedback::latest('id')->paginate(20)->withQueryString();

        return view('demo-feedback.index', compact('feedbacks'));
    }

    private function ensureDeveloperUnlocked(Request $request): void
    {
        $configuredKey = (string) config('app.demo_admin_key', '');
        $providedKey = $request->query('key');

        if ($configuredKey !== '' && is_string($providedKey) && hash_equals($configuredKey, $providedKey)) {
            $request->session()->put('demo_admin_unlocked', true);
        }

        if (! $request->session()->get('demo_admin_unlocked', false)) {
            abort(404);
        }
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless(config('app.demo_mode'), 404);

        $validated = $request->validate([
            'shop_name' => 'nullable|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:1000',
            'gst_dealer_type' => 'required|in:regular,composition',
            'invoice_prefix' => 'nullable|string|max:20',
            'retail_tax_mode' => 'required|in:inclusive,exclusive',
            'allow_negative_stock' => 'sometimes|boolean',
            'need_estimates' => 'sometimes|boolean',
            'freight_gst_applicable' => 'sometimes|boolean',
            'eway_tn_limit' => 'required|in:100000,50000',
            'wholesale_printer' => 'required|in:a4,a5,dot_matrix,thermal_80mm',
            'retail_printer' => 'required|in:thermal_80mm,thermal_58mm,a4',
            'label_printer' => 'required|in:thermal_50x25,thermal_38x25_2up,a4_sticker_sheet,none',
            'has_barcode_scanner' => 'sometimes|boolean',
            'product_categories' => 'nullable|array',
            'product_categories.*' => 'string|max:60',
            'print_layout_changes' => 'nullable|string|max:2000',
            'extra_fields_needed' => 'nullable|string|max:2000',
            'custom_reports_needed' => 'nullable|string|max:2000',
            'additional_notes' => 'nullable|string|max:3000',
            'old_data_migration' => 'required|in:fresh_start,excel_import',
            'submitted_from_url' => 'nullable|string|max:500',
        ]);

        $categories = collect($validated['product_categories'] ?? [])
            ->map(fn ($c) => trim((string) $c))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $feedback = DemoFeedback::create([
            'shop_name' => $validated['shop_name'] ?? null,
            'contact_person' => $validated['contact_person'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'gst_dealer_type' => $validated['gst_dealer_type'],
            'invoice_prefix' => ! empty($validated['invoice_prefix']) ? trim($validated['invoice_prefix']) : 'PVC/26-27/',
            'retail_tax_mode' => $validated['retail_tax_mode'],
            'allow_negative_stock' => $request->boolean('allow_negative_stock'),
            'need_estimates' => $request->boolean('need_estimates', true),
            'freight_gst_applicable' => $request->boolean('freight_gst_applicable', true),
            'eway_tn_limit' => (string) $validated['eway_tn_limit'],
            'wholesale_printer' => $validated['wholesale_printer'],
            'retail_printer' => $validated['retail_printer'],
            'label_printer' => $validated['label_printer'],
            'has_barcode_scanner' => $request->boolean('has_barcode_scanner'),
            'product_categories' => $categories,
            'print_layout_changes' => $validated['print_layout_changes'] ?? null,
            'extra_fields_needed' => $validated['extra_fields_needed'] ?? null,
            'custom_reports_needed' => $validated['custom_reports_needed'] ?? null,
            'additional_notes' => $validated['additional_notes'] ?? null,
            'old_data_migration' => $validated['old_data_migration'],
            'submitted_from_url' => $validated['submitted_from_url'] ?? $request->headers->get('referer'),
        ]);

        return response()->json([
            'status' => 'ok',
            'id' => $feedback->id,
            'message' => 'Thank you! Your requirements & feedback have been saved.',
        ], 201);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        Gate::authorize('is-owner');
        $this->ensureDeveloperUnlocked($request);

        $rows = DemoFeedback::latest('id')->get();
        $filename = 'demo_feedback_' . now()->format('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'ID',
                'Submitted At',
                'Shop Name',
                'Contact Person',
                'Phone',
                'Address',
                'GST Dealer Type',
                'Invoice Prefix',
                'Retail Tax Mode',
                'Allow Negative Stock',
                'Need Estimates',
                'Freight GST',
                'TN E-Way Limit',
                'Wholesale Printer',
                'Retail Printer',
                'Label Printer',
                'Has Barcode Scanner',
                'Product Categories',
                'Print Layout Changes',
                'Extra Fields Needed',
                'Custom Reports Needed',
                'Additional Notes',
                'Old Data Migration',
                'Submitted From URL',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->id,
                    $row->created_at?->format('d-m-Y H:i'),
                    $row->shop_name,
                    $row->contact_person,
                    $row->phone,
                    $row->address,
                    $row->gst_dealer_type,
                    $row->invoice_prefix,
                    $row->retail_tax_mode,
                    $row->allow_negative_stock ? 'Yes' : 'No',
                    $row->need_estimates ? 'Yes' : 'No',
                    $row->freight_gst_applicable ? 'Yes' : 'No',
                    $row->eway_tn_limit,
                    $row->wholesale_printer,
                    $row->retail_printer,
                    $row->label_printer,
                    $row->has_barcode_scanner ? 'Yes' : 'No',
                    implode(', ', $row->product_categories ?? []),
                    $row->print_layout_changes,
                    $row->extra_fields_needed,
                    $row->custom_reports_needed,
                    $row->additional_notes,
                    $row->old_data_migration,
                    $row->submitted_from_url,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
