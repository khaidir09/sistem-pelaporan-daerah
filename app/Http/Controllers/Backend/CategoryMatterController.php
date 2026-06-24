<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\MatterCategory;
use Illuminate\Http\Request;

class CategoryMatterController extends Controller
{
    public function index()
    {
        $categories = MatterCategory::all();
        return view('category_matter.index', compact('categories'));
    }

    public function create()
    {
        return view('category_matter.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        MatterCategory::create([
            'name' => $request->name,
        ]);

        $notification = array(
            'message' => 'Kategori Urusan berhasil ditambahkan',
            'alert-type' => 'success'
        );
        return redirect()->route('category_matter.index')->with($notification);
    }

    public function edit($id)
    {
        $category = MatterCategory::findOrFail($id);
        return view('category_matter.edit', compact('category'));
    }

    public function update(Request $request, string $id)
    {
        $category = MatterCategory::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $category->update([
            'name' => $request->name,
        ]);

        $notification = array(
            'message' => 'Kategori Urusan berhasil diperbarui',
            'alert-type' => 'success'
        );
        return redirect()->route('category_matter.index')->with($notification);
    }

    public function destroy($id)
    {
        MatterCategory::find($id)->delete();

        $notification = array(
            'message' => 'Kategori Urusan berhasil dihapus',
            'alert-type' => 'success'
        );
        return redirect()->back()->with($notification);
    }
}
