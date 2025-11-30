<?php

namespace App\Http\Controllers;

use App\Models\Entity;
use Omaralalwi\Gpdf\Facade\Gpdf;
// use Omaralalwi\Gpdf\Gpdf;
use App\Models\RevenuesExpenses;
use App\Models\JourbalEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
// use Omaralalwi\Gpdf\Facade\Gpdf;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Mpdf\Mpdf;
use Illuminate\Support\Facades\Storage; // إذا تريد استخدام DomPDF بدل Gpdf


class RevenuesExpensesController extends Controller
{
    public function index()
    {
        $revenuesExpenses = Auth::user()
            ->revenuesExpenses()
            ->with('entity:id,name') // جلب الاسم فقط من جدول entities
            ->get();
        // $revenuesExpenses = Auth::user()->revenuesExpenses;
        return response()->json($revenuesExpenses);
    }

    public function store(Request $request)
    {
        $user_id = Auth::user()->id;
        $data = $request->validate([
            'entity_id' => 'required|exists:entities,id',
            'type' => 'required|in:income,expense',
            'amount' => 'required|numeric',
            'description' => 'nullable|string',
            'date' => 'required|date',
        ]);
        $data['created_by'] = $user_id;

        $revenuesExpense = RevenuesExpenses::create($data);
        return response()->json($revenuesExpense, 201);
    }

    public function update(Request $request, $id)
    {
        $user_id = Auth::user()->id;
        $revenuesExpenses = RevenuesExpenses::findOrFail($id);

        if ($revenuesExpenses->created_by !== $user_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = $request->validate([
            'entity_id' => 'sometimes|exists:entities,id',
            'type' => 'sometimes|in:income,expense',
            'amount' => 'sometimes|numeric',
            'description' => 'sometimes|nullable|string',
            'date' => 'sometimes|date',
        ]);

        // التحديث الصحيح
        $revenuesExpenses->update($data);

        return response()->json($revenuesExpenses, 200);
    }


    public function show($id)
    {
        $user_id = Auth::user()->id;
        $revenuesExpenses = RevenuesExpenses::findOrFail($id);
        if ($revenuesExpenses->created_by !== $user_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        } else {
            return response()->json($revenuesExpenses);
        }
    }

    public function destroy($id)
    {
        $user_id = Auth::user()->id;
        $revenuesExpenses = RevenuesExpenses::findOrFail($id);
        if ($revenuesExpenses->created_by !== $user_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        } else {
            $revenuesExpenses->delete();
            return response()->json(['message' => 'Deleted successfully']);
        }
    }

    public function RevenuesExpensesSearch(Request $request)
    {
        $user_id = Auth::user()->id;

        if ($request->has('created_by') && $request->created_by != $user_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $query = RevenuesExpenses::query();

        // فلترة حسب النوع
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // تاريخ محدد
        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        }

        // بين تاريخين
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        }

        // البحث بالكلمة keyword مع OR على أكثر من عمود
        if ($request->filled('keyword')) {
            $keyword = '%' . $request->keyword . '%';

            $query->where(function ($q) use ($keyword) {
                $q->where('description', 'like', $keyword)
                    ->orWhere('amount', 'like', $keyword)
                    ->orWhere('date', 'like', $keyword)
                    ->orWhere('entity_id', 'like', $keyword);
            });
        }

        // فلترة حسب الكيان
        if ($request->filled('entity_id')) {
            $query->where('entity_id', $request->entity_id);
        }

        // الفلترة حسب المبلغ
        if ($request->filled('min_amount')) {
            $query->where('amount', '>=', $request->min_amount);
        }

        if ($request->filled('max_amount')) {
            $query->where('amount', '<=', $request->max_amount);
        }

        // المستخدم المُنشئ
        if ($request->filled('created_by')) {
            $query->where('created_by', $request->created_by);
        }

        // ترتيب تنازلي حسب التاريخ
        $query->orderBy('date', 'desc');

        return response()->json($query->get());
    }

    public function incomeSearch(Request $request)
    {
        $query = RevenuesExpenses::query()->where('type', 'income');

        // البحث في وصف العملية + اسم العامل/المشروع + المبلغ + التاريخ
        if ($request->filled('keyword')) {
            $keyword = $request->keyword;

            $query->where(function ($q) use ($keyword) {
                $q->where('description', 'like', "%$keyword%")
                    ->orWhere('amount', 'like', "%$keyword%")
                    ->orWhere('date', 'like', "%$keyword%")
                    ->orWhereHas('entity', function ($qe) use ($keyword) {
                        $qe->where('name', 'like', "%$keyword%");
                    });
            });
        }

        $results = $query->with('entity')->orderBy('date', 'desc')->get();

        return response()->json($results);
    }

    public function expenseSearch(Request $request)
    {
        $query = RevenuesExpenses::query()->where('type', 'expense');

        // البحث في وصف العملية + اسم العامل/المشروع + المبلغ + التاريخ
        if ($request->filled('keyword')) {
            $keyword = $request->keyword;

            $query->where(function ($q) use ($keyword) {
                $q->where('description', 'like', "%$keyword%")
                    ->orWhere('amount', 'like', "%$keyword%")
                    ->orWhere('date', 'like', "%$keyword%")
                    ->orWhereHas('entity', function ($qe) use ($keyword) {
                        $qe->where('name', 'like', "%$keyword%");
                    });
            });
        }

        $results = $query->with('entity')->orderBy('date', 'desc')->get();

        return response()->json($results);
    }

    public function getIncomes()
    {
        $user_id = Auth::user()->id;
        $revenuesExpenses = RevenuesExpenses::where('created_by', $user_id)
            ->where('type', 'income')
            ->with('entity:id,name') // جلب الاسم فقط من جدول entities
            ->get();
        return response()->json($revenuesExpenses);
    }

    public function getExpenses()
    {
        $user_id = Auth::user()->id;
        $revenuesExpenses = RevenuesExpenses::where('created_by', $user_id)
            ->where('type', 'expense')
            ->with('entity:id,name') // جلب الاسم فقط من جدول entities
            ->get();
        return response()->json($revenuesExpenses);
    }




    public function getEntityStatement($entity_id)
    {
        $entity = Entity::findOrFail($entity_id);

        // 1. جلب العمليات من جدول RevenuesExpenses
        $rev_exp = RevenuesExpenses::where('entity_id', $entity_id)
            ->select('id', 'date', 'amount', 'type', 'description')
            ->get();

        // تحويل العمليات لإضافة حقول حسابية
        $rev_exp->transform(function ($item) {
            $item->source = 'revenue_expense';
            if ($item->type === 'income') {
                $item->amount_income = $item->amount;
                $item->amount_outcome = 0;
            } else { // expense
                $item->amount_income = 0;
                $item->amount_outcome = $item->amount;
            }
            return $item;
        });

        // 2. جلب القيود من JourbalEntry
        $journal = JourbalEntry::where('debit_entity_id', $entity_id)
            ->orWhere('credit_entity_id', $entity_id)
            ->select('id', 'date', 'amount', 'description', 'debit_entity_id', 'credit_entity_id')
            ->get();

        // تحويل العمليات لإضافة حقول حسابية
        $journal->transform(function ($item) use ($entity_id) {
            $item->source = 'journal';
            $item->amount_income = $item->credit_entity_id == $entity_id ? $item->amount : 0;
            $item->amount_outcome = $item->debit_entity_id == $entity_id ? $item->amount : 0;
            return $item;
        });

        // 3. دمج العمليات وفرزها حسب التاريخ
        $transactions = $rev_exp->merge($journal)
            ->sortBy(function ($t) {
                return strtotime($t->date);
            })
            ->values();

        // 4. حساب الإجماليات
        $total_income = $transactions->sum('amount_income');
        $total_expense = $transactions->sum('amount_outcome');
        $balance = $total_income - $total_expense;

        // 5. تجهيز الفيو
        $html = view('pdf.entity-statement', [
            'entity'        => $entity,
            'transactions'  => $transactions,
            'total_income'  => $total_income,
            'total_expense' => $total_expense,
            'balance'       => $balance
        ])->render();

        // 6. إنشاء PDF
        $pdfContent = Gpdf::generate($html, [
            'fonts' => [
                'Tajawal' => storage_path('fonts/Tajawal-Normal.ttf')
            ],
            'default_font' => 'Tajawal',
            'rtl' => true,
        ]);

        $entityName = preg_replace('/[^\w\-]/u', '-', $entity->name);
        $date = date('d-m-Y');
        $fileName = "كشف-حساب-{$entityName}-{$date}.pdf";

        $path = 'statements/' . $fileName;
        Storage::disk('public')->put($path, $pdfContent);

        $url = asset('storage/' . $path);

        return response()->json([
            'success' => true,
            'url' => $url
        ]);
    }








    public function getLast5states()
    {
        $user_id = Auth::user()->id;
        $transactions = RevenuesExpenses::where('created_by', $user_id)
            ->orderBy('date', 'desc')
            ->take(5)
            ->get();
        return response()->json($transactions);
    }
}
