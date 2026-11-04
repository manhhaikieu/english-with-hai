<?php

namespace common\widgets;

use Yii;
use yii\base\Widget;
use yii\helpers\Html;
use yii\web\View;

/**
 * Alert widget renders a message from session flash. All flash messages are displayed
 * in the sequence they were assigned using setFlash. You can set message as following:
 *
 * ```php
 * Yii::$app->session->setFlash('error', 'This is the message');
 * Yii::$app->session->setFlash('success', 'This is the message');
 * Yii::$app->session->setFlash('info', 'This is the message');
 * ```
 *
 * Multiple messages could be set as follows:
 *
 * ```php
 * Yii::$app->session->setFlash('error', ['Error 1', 'Error 2']);
 * ```
 *
 * @author Kartik Visweswaran <kartikv2@gmail.com>
 * @author Alexander Makarov <sam@rmcreative.ru>
 */
class Alert extends Widget
{
    /**
     * @var array the alert types configuration for the flash messages.
     * This array is setup as $key => $value, where:
     * - key: the name of the session flash variable
     * - value: the bootstrap alert type (i.e. danger, success, info, warning)
     */
    public $alertTypes = [
        'error' => 'error',
        'danger' => 'error',
        'success' => 'success',
        'info' => 'info',
        'warning' => 'warning',
    ];

    /**
     * {@inheritdoc}
     */
    public function run()
    {
        $this->registerAssets();

        $session = Yii::$app->session;
        $flashes = $session->getAllFlashes(false);
        $items = [];

        foreach ($flashes as $type => $flash) {
            if (!isset($this->alertTypes[$type])) {
                continue;
            }

            foreach ((array) $flash as $i => $message) {
                $growlType = $this->alertTypes[$type];
                $items[] = Html::tag('div',
                    Html::tag('span', $this->icon($growlType), [
                        'class' => 'app-growl__icon',
                        'aria-hidden' => 'true',
                    ])
                    . Html::tag('div', Html::encode((string) $message), [
                        'class' => 'app-growl__message',
                    ])
                    . Html::button('&times;', [
                        'type' => 'button',
                        'class' => 'app-growl__close',
                        'aria-label' => Yii::t('app', 'Close'),
                        'data-growl-close' => true,
                    ]), [
                        'id' => $this->getId() . '-' . $type . '-' . $i,
                        'class' => 'app-growl app-growl--' . $growlType,
                        'role' => $growlType === 'error' ? 'alert' : 'status',
                        'data-growl' => true,
                        'data-growl-timeout' => $growlType === 'error' ? 6500 : 4500,
                    ]);
            }

            $session->removeFlash($type);
        }

        return Html::tag('div', implode('', $items), [
            'id' => 'app-growl-region',
            'class' => 'app-growl-region',
            'aria-live' => 'polite',
            'aria-atomic' => 'false',
        ]);
    }

    private function icon(string $type): string
    {
        return [
            'success' => '&#10003;',
            'error' => '!',
            'warning' => '!',
            'info' => 'i',
        ][$type] ?? 'i';
    }

    private function registerAssets(): void
    {
        $this->getView()->registerCss(<<<'CSS'
.app-growl-region{position:fixed;z-index:20000;top:20px;right:20px;display:flex;width:min(390px,calc(100vw - 32px));flex-direction:column;gap:12px;pointer-events:none}
.app-growl{display:grid;grid-template-columns:34px minmax(0,1fr) 28px;gap:11px;align-items:center;padding:13px 12px 13px 14px;border:1px solid;border-radius:15px;background:#fff;box-shadow:0 18px 48px rgba(35,27,10,.18);color:#2d281d;pointer-events:auto;animation:app-growl-in .22s ease-out both}
.app-growl.is-leaving{animation:app-growl-out .18s ease-in both}
.app-growl__icon{display:grid;width:34px;height:34px;place-items:center;border-radius:10px;font-size:18px;font-weight:800}
.app-growl__message{min-width:0;font-size:max(13.3333px,.875rem);font-weight:650;line-height:1.45;overflow-wrap:anywhere}
.app-growl__close{display:grid;width:28px;height:28px;padding:0;place-items:center;border:0;border-radius:8px;background:transparent;color:currentColor;font:inherit;font-size:21px;line-height:1;cursor:pointer;opacity:.62}
.app-growl__close:hover,.app-growl__close:focus-visible{background:rgba(0,0,0,.07);opacity:1;outline:none}
.app-growl--success{border-color:#8ce8c5;background:#ecfff7}.app-growl--success .app-growl__icon{background:#d1f7e8;color:#087b58}
.app-growl--error{border-color:#f0aca5;background:#fff3f1}.app-growl--error .app-growl__icon{background:#ffe0dc;color:#b93629}
.app-growl--warning{border-color:#f1d27b;background:#fff9e7}.app-growl--warning .app-growl__icon{background:#ffedb5;color:#8d6500}
.app-growl--info{border-color:#b5d7f2;background:#f2f9ff}.app-growl--info .app-growl__icon{background:#ddecfa;color:#246b9e}
html[data-theme=dark] .app-growl{color:#f4f0e5;box-shadow:0 18px 48px rgba(0,0,0,.42)}
html[data-theme=dark] .app-growl--success{background:#173b30;border-color:#2b8e6d}html[data-theme=dark] .app-growl--error{background:#472724;border-color:#a8554c}html[data-theme=dark] .app-growl--warning{background:#463918;border-color:#9c7d29}html[data-theme=dark] .app-growl--info{background:#20384b;border-color:#47799e}
@keyframes app-growl-in{from{opacity:0;transform:translate3d(20px,-8px,0)}to{opacity:1;transform:none}}
@keyframes app-growl-out{to{opacity:0;transform:translate3d(24px,0,0)}}
@media(max-width:575px){.app-growl-region{top:12px;right:16px;left:16px;width:auto}}
@media(prefers-reduced-motion:reduce){.app-growl,.app-growl.is-leaving{animation:none}}
CSS, [], 'app-growl-styles');

        $this->getView()->registerJs(<<<'JS'
(function () {
    var region = document.getElementById('app-growl-region');
    if (!region) return;

    function removeGrowl(item) {
        if (!item || item.classList.contains('is-leaving')) return;
        item.classList.add('is-leaving');
        window.setTimeout(function () { item.remove(); }, 190);
    }

    function arm(item, timeout) {
        var close = item.querySelector('[data-growl-close]');
        if (close) close.addEventListener('click', function () { removeGrowl(item); });
        var duration = Number(timeout || item.dataset.growlTimeout || 4500);
        if (duration > 0) window.setTimeout(function () { removeGrowl(item); }, duration);
    }

    window.appGrowl = function (message, type, options) {
        options = options || {};
        type = ['success', 'error', 'warning', 'info'].indexOf(type) >= 0 ? type : 'info';
        var item = document.createElement('div');
        item.className = 'app-growl app-growl--' + type;
        item.setAttribute('role', type === 'error' ? 'alert' : 'status');
        var icon = document.createElement('span');
        icon.className = 'app-growl__icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = type === 'success' ? '✓' : (type === 'info' ? 'i' : '!');
        var text = document.createElement('div');
        text.className = 'app-growl__message';
        text.textContent = String(message || '');
        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'app-growl__close';
        close.setAttribute('aria-label', 'Close');
        close.setAttribute('data-growl-close', '');
        close.innerHTML = '&times;';
        item.append(icon, text, close);
        region.appendChild(item);
        arm(item, options.timeout);
        return item;
    };

    region.querySelectorAll('[data-growl]').forEach(function (item) { arm(item); });
}());
JS, View::POS_READY, 'app-growl-script');
    }
}
