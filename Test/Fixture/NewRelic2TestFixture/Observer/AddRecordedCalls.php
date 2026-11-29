<?php declare(strict_types=1);

namespace Yireo\NewRelic2TestFixture\Observer;

use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Yireo\NewRelic2TestFixture\Recorder;

class AddRecordedCalls implements ObserverInterface
{
    public function execute(Observer $observer)
    {
        $response = $observer->getEvent()->getResponse();
        if (!$response instanceof HttpResponse) {
            return;
        }

        $content = (string)$response->getContent();
        if (!str_contains($content, '</body>')) {
            return;
        }

        $json = json_encode(Recorder::getCalls(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $script = '<script type="application/json" id="newrelic2-test-calls">' . $json . '</script>';
        $response->setContent(str_replace('</body>', $script . '</body>', $content));
    }
}
