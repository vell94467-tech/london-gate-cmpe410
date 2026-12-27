<?php

namespace App\Http\Controllers;

use App\Accounting\Access;
use App\Accounting\Ledger;
use App\Accounting\Money;
use App\Services\VisaCatalogue;
use App\Http\Requests\SaveVisaCatalogueEntryRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;

class VisaCatalogueController extends Controller
{
    public function index(Request $r)
    {
        Access::check($r->user(), 'costs');
        $data = app(VisaCatalogue::class)->read();

        return Inertia::render('Admin/Books/VisaCatalogue', ['visas' => $data['visas'] ?? []]);
    }

    public function save(SaveVisaCatalogueEntryRequest $r, Ledger $ledger)
    {
        $d = $r->validated();
        $path = app(VisaCatalogue::class)->path();
        $handle = fopen($path, 'c+');
        if (! $handle || ! flock($handle, LOCK_EX)) {
            abort(503, 'The catalogue is busy. Try again.');
        }
        try {
            $data = json_decode(stream_get_contents($handle), true, 512, JSON_THROW_ON_ERROR);
            $original = $d['original_id'] ?? null;
            unset($d['original_id']);
            $index = null;
            foreach ($data['visas'] as $i => $visa) {
                if ($visa['id'] === $original) {
                    $index = $i;
                } elseif ($visa['id'] === $d['id']) {
                    Money::fail('id', 'This catalogue ID is already in use.');
                }
            }
            if ($original && $index === null) {
                Money::fail('id', 'The original catalogue entry no longer exists.');
            }
            if ($index !== null) {
                $data['visas'][$index] = array_replace($data['visas'][$index], $d);
            } else {
                $data['visas'][] = $d + ['flag' => '', 'opts' => [], 'activeOpt' => 0];
            }
            $backup = config('visas.backup_path');
            if (! file_exists($backup)) {
                File::ensureDirectoryExists(dirname($backup));
                abort_unless(copy($path, $backup), 503, 'The catalogue backup could not be saved.');
            }
            $data['updated_at'] = now()->toDateTimeString();
            $content = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            rewind($handle);
            fwrite($handle, $content);
            ftruncate($handle, strlen($content));
            fflush($handle);
            $ledger->audit($r->user()->id, 'save', 'visa_catalogue', 0, 'Visa catalogue entry saved', ['id' => $d['id']]);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }

        return back()->with('success','Visa catalogue updated.');
    }
}
