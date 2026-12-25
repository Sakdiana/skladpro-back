<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Models\Setting;
use App\Support\Defaults;
use App\Support\Telegram;
use Illuminate\Http\Request;

class SettingsController extends ApiController
{
    public function show()
    {
        return Setting::getValue('system', Defaults::settings());
    }

    public function update(Request $request)
    {
        $this->required($request->all(), ['programName' => 'Наименование программы', 'archiveDays' => 'Срок архивирования заявки']);
        $settings = array_replace($this->show(), $request->all());

        return Setting::putValue('system', $settings);
    }

    /** POST /settings/telegram/check — проверить токен бота через Telegram Bot API */
    public function checkTelegram(Request $request)
    {
        $token = (string) $request->input('token', '');
        if (! preg_match('/^\d{6,}:[\w-]{20,}$/', $token)) {
            throw new ApiException(400, 'Неверный формат токена');
        }
        $bot = Telegram::getMe($token);
        if (! $bot) {
            throw new ApiException(400, 'Бот с таким токеном не найден');
        }

        return ['name' => $bot['first_name'] ?? '', 'username' => '@'.($bot['username'] ?? '')];
    }

    public function labelTemplate()
    {
        return Setting::getValue('label_template', Defaults::labelTemplate());
    }

    public function updateLabelTemplate(Request $request)
    {
        $this->required($request->all(), ['width' => 'Ширина этикетки', 'height' => 'Высота этикетки']);
        $tpl = array_replace($this->labelTemplate(), $request->all(), [
            'width' => $this->num($request->input('width')),
            'height' => $this->num($request->input('height')),
        ]);

        return Setting::putValue('label_template', $tpl);
    }

    /** GET /stage-options — варианты этапов заявок */
    public function stageOptions()
    {
        return Defaults::stageOptions();
    }
}
