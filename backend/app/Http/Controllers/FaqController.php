<?php
// ============================================================
// FILE: app/Http/Controllers/FaqController.php  (replace existing)
// Module 7 — FAQ & Knowledge Base Subsystem
// UC029, UC030, UC031, UC032
// ============================================================

namespace App\Http\Controllers;

use App\Models\Faq;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FaqController extends Controller
{
    // ──────────────────────────────────────────────────────────
    // UC029: View FAQ List
    // GET /api/faq
    // ──────────────────────────────────────────────────────────
    public function index()
    {
        try {
            $faqs = Faq::where('status', 'published')
                ->orderBy('category')
                ->orderBy('question_eng')
                ->get();

            // A1: No FAQ Available
            if ($faqs->isEmpty()) {
                return response()->json([
                    'message'  => 'No FAQ information available',
                    'has_data' => false,
                    'data'     => [],
                ], 200);
            }

            return response()->json([
                'has_data' => true,
                'data'     => $faqs,
            ]);

        } catch (\Exception $e) {
            Log::error('FAQ index failed', ['error' => $e->getMessage()]);
            // A2: Database Failure
            return response()->json([
                'message' => 'Unable to retrieve FAQ list',
            ], 500);
        }
    }

    // Admin: Get ALL FAQs including drafts
    // GET /api/admin/faq
    public function adminIndex()
    {
        try {
            $faqs = Faq::orderBy('category')->orderBy('question_eng')->get();

            return response()->json([
                'has_data' => $faqs->isNotEmpty(),
                'total'     => $faqs->count(),
                'published' => $faqs->where('status', 'published')->count(),
                'draft'     => $faqs->where('status', 'draft')->count(),
                'data'      => $faqs,
            ]);

        } catch (\Exception $e) {
            Log::error('FAQ adminIndex failed', ['error' => $e->getMessage()]);
            return response()->json([
                'message' => 'Unable to retrieve FAQ list',
            ], 500);
        }
    }

    // ──────────────────────────────────────────────────────────
    // UC030: View FAQ Details
    // GET /api/faq/{id}
    // ──────────────────────────────────────────────────────────
    public function show($id)
    {
        try {
            $faq = Faq::where('status', 'published')->find($id);

            // A1: FAQ Not Found
            if (!$faq) {
                return response()->json([
                    'message' => 'FAQ information not found',
                ], 404);
            }

            // Increment view count
            $faq->increment('views');

            return response()->json([
                'has_data' => true,
                'data'     => $faq,
            ]);

        } catch (\Exception $e) {
            Log::error('FAQ show failed', ['faq_id' => $id, 'error' => $e->getMessage()]);
            // A2: Database Failure
            return response()->json([
                'message' => 'Unable to retrieve FAQ details',
            ], 500);
        }
    }

    // ──────────────────────────────────────────────────────────
    // UC031: Search FAQ Information
    // GET /api/faq/search?q=keyword
    // ──────────────────────────────────────────────────────────
    public function search(Request $request)
    {
        $keyword = trim((string) $request->get('q', ''));

        // A2: Empty Search Input
        if (empty($keyword)) {
            return response()->json([
                'message' => 'Search field cannot be empty',
            ], 422);
        }

        if (mb_strlen($keyword) > 200) {
            return response()->json([
                'message' => 'Search query is too long',
            ], 422);
        }

        try {
            $faqs = Faq::where('status', 'published')
                ->where(function ($query) use ($keyword) {
                    $query->where('question_eng',   'LIKE', "%{$keyword}%")
                          ->orWhere('answer_eng',   'LIKE', "%{$keyword}%")
                          ->orWhere('question_malay','LIKE', "%{$keyword}%")
                          ->orWhere('answer_malay',  'LIKE', "%{$keyword}%")
                          ->orWhere('keywords',       'LIKE', "%{$keyword}%")
                          ->orWhere('category',       'LIKE', "%{$keyword}%");
                })
                ->get();

            // A1: No Matching Results
            if ($faqs->isEmpty()) {
                return response()->json([
                    'message'  => 'No matching FAQ found',
                    'has_data' => false,
                    'data'     => [],
                ], 200);
            }

            return response()->json([
                'has_data' => true,
                'keyword'  => $keyword,
                'count'    => $faqs->count(),
                'data'     => $faqs,
            ]);

        } catch (\Exception $e) {
            Log::error('FAQ search failed', ['error' => $e->getMessage()]);
            return response()->json([
                'message' => 'Unable to process search request',
            ], 500);
        }
    }

    // ──────────────────────────────────────────────────────────
    // UC032: Manage FAQ — Add FAQ
    // POST /api/admin/faq
    // ──────────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $validated = $request->validate([
            'question_eng'   => 'required|string|max:255',
            'answer_eng'     => 'required|string',
            'question_malay' => 'nullable|string|max:255',
            'answer_malay'   => 'nullable|string',
            'keywords'       => 'nullable|string|max:255',
            'category'       => 'nullable|string|max:100',
            'status'         => 'nullable|in:published,draft',
        ]);

        try {
            $faq = Faq::create([
                'question_eng'   => $validated['question_eng'],
                'answer_eng'     => $validated['answer_eng'],
                'question_malay' => $validated['question_malay'] ?? null,
                'answer_malay'   => $validated['answer_malay'] ?? null,
                'keywords'       => $validated['keywords'] ?? null,
                'category'       => $validated['category'] ?? 'General',
                'status'         => $validated['status'] ?? 'published',
                'views'          => 0,
            ]);

            return response()->json([
                'message' => 'FAQ created successfully',
                'data'    => $faq,
            ], 201);

        } catch (\Exception $e) {
            Log::error('FAQ store failed', ['error' => $e->getMessage()]);
            // A4: Database Failure
            return response()->json([
                'message' => 'Unable to process FAQ request',
            ], 500);
        }
    }

    // ──────────────────────────────────────────────────────────
    // UC032: Manage FAQ — Update FAQ
    // PUT /api/admin/faq/{id}
    // ──────────────────────────────────────────────────────────
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'question_eng'   => 'sometimes|required|string|max:255',
            'answer_eng'     => 'sometimes|required|string',
            'question_malay' => 'nullable|string|max:255',
            'answer_malay'   => 'nullable|string',
            'keywords'       => 'nullable|string|max:255',
            'category'       => 'nullable|string|max:100',
            'status'         => 'sometimes|in:published,draft',
        ]);

        try {
            $faq = Faq::find($id);

            if (!$faq) {
                return response()->json([
                    'message' => 'FAQ not found',
                ], 404);
            }

            $faq->update($validated);

            return response()->json([
                'message' => 'FAQ updated successfully',
                'data'    => $faq,
            ]);

        } catch (\Exception $e) {
            Log::error('FAQ update failed', ['faq_id' => $id, 'error' => $e->getMessage()]);
            // A4: Database Failure
            return response()->json([
                'message' => 'Unable to process FAQ request',
            ], 500);
        }
    }

    // ──────────────────────────────────────────────────────────
    // UC032: Manage FAQ — Delete FAQ
    // DELETE /api/admin/faq/{id}
    // ──────────────────────────────────────────────────────────
    public function destroy($id)
    {
        try {
            $faq = Faq::find($id);

            if (!$faq) {
                return response()->json([
                    'message' => 'FAQ not found',
                ], 404);
            }

            $faq->delete();

            return response()->json([
                'message' => 'FAQ deleted successfully',
            ]);

        } catch (\Exception $e) {
            Log::error('FAQ destroy failed', ['faq_id' => $id, 'error' => $e->getMessage()]);
            // A4: Database Failure
            return response()->json([
                'message' => 'Unable to process FAQ request',
            ], 500);
        }
    }

    // Get FAQ categories list
    // GET /api/faq-categories
    public function categories()
    {
        $categories = Faq::where('status', 'published')
            ->select('category')
            ->distinct()
            ->pluck('category');

        return response()->json($categories);
    }
}
