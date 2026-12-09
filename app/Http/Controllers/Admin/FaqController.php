<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Http\Request;

/** Platform FAQs the chatbot answers from. */
class FaqController extends Controller
{
    public function index()
    {
        return view('admin.faqs', ['faqs' => Faq::orderBy('question')->get()]);
    }

    public function store(Request $request)
    {
        Faq::create($request->validate([
            'question' => 'required|string|max:150',
            'answer' => 'required|string|max:800',
            'keywords' => 'required|string|max:300',
        ]));

        return back()->with('status', 'FAQ added. The chatbot can answer it right away.');
    }

    public function destroy(Faq $faq)
    {
        $faq->delete();

        return back()->with('status', 'FAQ deleted.');
    }
}
