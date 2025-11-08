<?php

namespace App\Http\Controllers;

use App\Http\Resources\UploadResource;
use App\Jobs\ProcessProductCsv;
use App\Models\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;

class UploadController extends Controller
{
    public function index()
    {
        return view('uploads.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'file' => ['required','file']
        ]);

        $file = $request->file('file');
        $content = file_get_contents($file->getRealPath());
        $sha = hash('sha256', $content);

        $existing = Upload::where('content_sha256', $sha)
            ->whereIn('status', ['pending','processing','completed'])
            ->latest()->first();

        if ($existing) {
            return response()->json(['upload' => new UploadResource($existing)], 200);
        }

        $storedPath = $file->store('uploads');
        
         $upload = Upload::create([
            'original_name' => $file->getClientOriginalName(),
            'stored_path'   => $storedPath,
            'content_sha256'=> $sha,
            'status'        => 'pending',
        ]);

        Queue::push(new ProcessProductCsv($upload->id));

        return response()->json(['upload' => new UploadResource($upload)], 201);
    }

    public function list()
    {
        $uploads = Upload::orderByDesc('created_at')->limit(50)->get();
        return UploadResource::collection($uploads);
    }
}
