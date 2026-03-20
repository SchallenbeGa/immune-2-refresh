<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\Console\Output\BufferedOutput;

class InternalArtisanController extends Controller
{
    /**
     * Handle incoming secure artisan execution requests from internal workers (Python).
     */
    public function execute(Request $request)
    {
        $command = $request->input('command');
        $argsString = $request->input('args', '');

        if (empty($command)) {
            return response()->json(['error' => 'No command provided'], 400);
        }

        Log::info("Internal request to execute Artisan command: {$command} {$argsString}");

        // Parse arguments string recursively into an array manageable by Artisan::call()
        $parameters = [];
        if (!empty(trim($argsString))) {
            // Very simple parser for '--flag=value' or '--flag' 
            $parts = explode(' ', trim($argsString));
            foreach ($parts as $part) {
                if (str_starts_with($part, '--')) {
                    if (str_contains($part, '=')) {
                        [$key, $value] = explode('=', $part, 2);
                        // Remove surrounding quotes if they exist
                        $value = trim($value, "'\"");
                        $parameters[$key] = $value;
                    } else {
                        // Flag with no value
                        $parameters[$part] = true;
                    }
                } else {
                    // Positional arguments - unfortunately Artisan::call() with string array
                    // requires named arguments or a fully parsed array.
                    // This is a naive implementation, ideally args are passed properly via dict.
                    // For simplicity, we just pass the raw input if it's not a clear flag.
                }
            }
        }

        try {
            $outputBuffer = new BufferedOutput();
            // Artisan call works beautifully with string parameters but we need to strip extraneous spaces
            $exitCode = Artisan::call($command, $parameters, $outputBuffer);
            $output = $outputBuffer->fetch();

            return response()->json([
                'status' => 'success',
                'command' => $command,
                'exit_code' => $exitCode,
                'output' => $output
            ]);
        } catch (\Exception $e) {
            Log::error("Failed executing artisan command from Python workflow: {$e->getMessage()}");
            return response()->json([
                'status' => 'error',
                'command' => $command,
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
