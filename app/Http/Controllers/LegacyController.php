<?php
namespace App\Http\Controllers;
use App\Http\Requests\ConfirmVisaAdminPasswordRequest;
use App\Http\Requests\SubmitLegacyFormRequest;
use App\Http\Requests\TrackApplicationRequest;
use App\Legacy\LegacyExit;
use App\Legacy\Runtime;
use Illuminate\Http\Request;
use Inertia\Inertia;
class LegacyController extends Controller {
    public function confirmVisaAdminPassword(ConfirmVisaAdminPasswordRequest $request)
    {
        $request->session()->put('visa_password_confirmed_at', time());

        $action = $request->query('action');
        $id = $request->query('id');
        $query = array_filter([
            'action' => in_array($action, ['new', 'edit'], true) ? $action : null,
            'id' => is_string($id) && ctype_digit($id) ? $id : null,
        ]);

        return redirect()->to('/admin/visas/services.php'.($query ? '?'.http_build_query($query) : ''));
    }

    public function submitForm(SubmitLegacyFormRequest $request, string $path)
    {
        return $this->__invoke($request, $path);
    }

    public function trackApplication(TrackApplicationRequest $request)
    {
        return $this->__invoke($request, 'customer/track_application.php');
    }

    public function __invoke(Request $request, string $path) {
        abort_unless(in_array($path, config('legacy.pages'), true), 404);
        if (str_starts_with($path, 'admin/') || str_starts_with($path, 'whatsapp/') ||
            (str_starts_with($path, 'api/') && $path !== 'api/currency.php')) {
            if (!$request->user()) return redirect('/admin/login.php');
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
            $viewData = $request instanceof TrackApplicationRequest
                ? ['lookupRef' => $request->reference(), 'referenceError' => $request->referenceError()]
                : [];
            chdir(dirname($file));
            (static function ($file, $viewData) {
                extract($viewData, EXTR_SKIP);
                require $file;
            })($file, $viewData);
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
