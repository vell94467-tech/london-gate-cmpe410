<?php
namespace App\Http\Controllers;
use App\Legacy\LegacyExit;
use App\Legacy\Runtime;
use Illuminate\Http\Request;
use Inertia\Inertia;
class LegacyController extends Controller {
    public function __invoke(Request $request, string $path) {
        abort_unless(in_array($path, config('legacy.pages'), true), 404);
        if (str_starts_with($path, 'admin/') || str_starts_with($path, 'whatsapp/') ||
            (str_starts_with($path, 'api/') && $path !== 'api/currency.php')) {
            if (!$request->user()) return redirect('/admin/login.php');
        }
        if ($request->isMethod('post') && $path === 'admin/capital/investments.php') {
            $data = $request->validate(['investment_date'=>'required|date_format:Y-m-d','description'=>'required|string|max:255','amount_usd'=>'required|decimal:0,2|min:0|max:9999999999.99','amount_iqd'=>'required|decimal:0,2|min:0|max:9999999999999.99','source'=>'nullable|string|max:100','notes'=>'nullable|string|max:5000']);
            if ((float)$data['amount_usd'] === 0.0 && (float)$data['amount_iqd'] === 0.0)
                throw \Illuminate\Validation\ValidationException::withMessages(['amount_usd'=>'Enter an investment amount in at least one currency.']);
        }
        if ($request->isMethod('post') && $path === 'admin/capital/receivables.php') {
            if ($request->has('add')) $request->validate(['customer_id'=>'required|integer|exists:customers,id','amount'=>'required|decimal:0,2|gt:0|max:9999999999.99','currency'=>'required|in:USD,IQD','due_date'=>'required|date_format:Y-m-d','notes'=>'nullable|string|max:5000']);
            if ($request->has('mark_received')) $request->validate(['receivable_id'=>'required|integer|exists:receivables,id']);
        }
        Runtime::$headers = []; Runtime::$status = 200;
        $_SESSION = $request->session()->all();
        $_GET = $request->query(); $_POST = $request->request->all();
        array_walk_recursive($_POST, function (&$value) { if ($value === null) $value = ''; });
        $_SERVER = array_replace($_SERVER, $request->server->all());
        $_SERVER['REQUEST_METHOD'] = $request->method();
        $_SERVER['PHP_SELF'] = $request->getBaseUrl().'/'.$path;
        $cwd = getcwd(); $file = base_path('legacy/'.$path); $level = ob_get_level();
        ob_start();
        try {
            chdir(dirname($file));
            (static function ($file) { require $file; })($file);
        } catch (LegacyExit $exit) {
            if (is_string($exit->output)) echo $exit->output;
        } catch (\Throwable $error) {
            while (ob_get_level() > $level) ob_end_clean();
            throw $error;
        } finally {
            chdir($cwd); $request->session()->replace($_SESSION);
        }
        $html = ob_get_clean();
        if (isset(Runtime::$headers['location'])) {
            $location = str_replace('/travel_agency_system/', $request->getBaseUrl().'/', Runtime::$headers['location']);
            if (!preg_match('~^(?:https?://|/)~i', $location)) {
                $dir = dirname($path);
                $location = $request->getBaseUrl().'/'.($dir === '.' ? '' : $dir.'/').$location;
            }
            return redirect()->to($location, Runtime::$status);
        }
        $type = Runtime::$headers['content-type'] ?? 'text/html; charset=UTF-8';
        if (str_starts_with($path, 'api/') || !str_contains($type, 'text/html') ||
            isset(Runtime::$headers['content-disposition']) || !preg_match('/<body\b/i', $html))
            return response($html, Runtime::$status, Runtime::$headers);
        return Inertia::render('Legacy/Page', ['document' => $html])->toResponse($request)->setStatusCode(Runtime::$status);
    }
}
