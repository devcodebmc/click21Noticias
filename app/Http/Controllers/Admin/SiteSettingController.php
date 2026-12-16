<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SiteSettingController extends Controller
{
    public function edit(): View
    {
        $pollInterval = SiteSetting::homePollInterval();
        $pollEnabled = $pollInterval > 0;
        $selectedPollInterval = $pollEnabled ? $pollInterval : 60;
        $pollIntervals = array_filter(
            SiteSetting::HOME_POLL_INTERVALS,
            fn (int $seconds): bool => $seconds > 0,
            ARRAY_FILTER_USE_KEY,
        );

        return view('admin.settings.index', compact(
            'pollInterval',
            'pollEnabled',
            'selectedPollInterval',
            'pollIntervals',
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $pollingEnabled = $request->boolean('home_poll_enabled');
        $pollIntervals = array_map(
            'strval',
            array_keys(array_filter(
                SiteSetting::HOME_POLL_INTERVALS,
                fn (int $seconds): bool => $seconds > 0,
                ARRAY_FILTER_USE_KEY,
            )),
        );

        $validated = $request->validate([
            'home_poll_enabled' => ['nullable', 'boolean'],
            'home_poll_interval' => [$pollingEnabled ? 'required' : 'nullable', Rule::in($pollIntervals)],
        ]);

        $previousInterval = SiteSetting::homePollInterval();
        $newInterval = $pollingEnabled ? (string) $validated['home_poll_interval'] : '0';
        SiteSetting::setValue(SiteSetting::HOME_POLL_INTERVAL_KEY, $newInterval);

        ActivityLogger::record('site.home_polling_updated', null, [
            'interval_seconds' => [
                'from' => $previousInterval,
                'to' => (int) $newInterval,
            ],
        ]);

        return back()->with('success', 'La frecuencia de actualización de portada se guardó correctamente.');
    }
}
