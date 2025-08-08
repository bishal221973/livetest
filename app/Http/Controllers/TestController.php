<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class TestController extends Controller
{
    public function upload(Request $request)
    {
        if ($request->hasFile('chunk')) {
            $path = $request->file('chunk')->store('live-uploads', 'public');

            return response()->json([
                'success' => true,
                'path' => $path,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'No video file uploaded.',
        ], 400);
    }
}
