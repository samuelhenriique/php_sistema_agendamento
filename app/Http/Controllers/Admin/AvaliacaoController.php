<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Avaliacao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AvaliacaoController extends Controller
{
    public function index(): View
    {
        return view('admin.avaliacoes.lista', ['reviews' => Avaliacao::orderBy('sort_order')->latest()->get()]);
    }

    public function create(): View
    {
        return view('admin.avaliacoes.formulario', ['review' => new Avaliacao(['rating' => 5, 'source' => 'google', 'active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Avaliacao::create($this->validated($request));

        return redirect()->route('admin.reviews.index')->with('status', 'Depoimento adicionado.');
    }

    public function edit(Avaliacao $review): View
    {
        return view('admin.avaliacoes.formulario', ['review' => $review]);
    }

    public function update(Request $request, Avaliacao $review): RedirectResponse
    {
        $review->update($this->validated($request));

        return redirect()->route('admin.reviews.index')->with('status', 'Depoimento atualizado.');
    }

    public function destroy(Avaliacao $review): RedirectResponse
    {
        $review->delete();

        return back()->with('status', 'Depoimento removido.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'author' => ['required', 'string', 'max:80'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['required', 'string', 'max:600'],
            'source' => ['required', Rule::in(array_keys(Avaliacao::SOURCES))],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [], ['author' => 'nome', 'rating' => 'nota', 'body' => 'depoimento', 'source' => 'origem']);

        $data['sort_order'] ??= 0;
        $data['active'] = $request->boolean('active');

        return $data;
    }
}
