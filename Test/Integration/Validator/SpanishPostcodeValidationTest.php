<?php

declare(strict_types=1);

namespace LokiCheckout\Sp\Test\Integration\Validator;

use LokiCheckout\Core\Util\Component\AddressStateProvider;
use LokiCheckout\Core\Validator\Component\PostcodeFormatValidator;
use LokiCheckout\Core\ViewModel\State\AddressStateInterface;
use Loki\Components\Component\ComponentInterface;
use Loki\Components\Config\XmlConfig;
use Magento\Directory\Model\Country\Postcode\ConfigInterface;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\TestFramework\Fixture\AppArea;
use PHPUnit\Framework\TestCase;

#[AppArea('frontend')]
class SpanishPostcodeValidationTest extends TestCase
{
    public function testValidSpanishPostcodesAreAccepted(): void
    {
        $validator = $this->getPostcodeFormatValidator();
        foreach (['28013', '08001'] as $postcode) {
            $this->assertTrue($validator->validate($postcode, $this->getPostcodeComponent()), $postcode);
        }
    }

    public function testInvalidSpanishPostcodesAreRejectedServerSide(): void
    {
        $validator = $this->getPostcodeFormatValidator();
        foreach (['ABCDE', '1234', '280133', '<script>'] as $postcode) {
            $result = $validator->validate($postcode, $this->getPostcodeComponent());
            $this->assertIsArray($result, $postcode);
            $this->assertStringContainsString('needs to be in the format', (string)$result[0], $postcode);
        }
    }

    public function testPostcodeComponentsKeepServerSideValidator(): void
    {
        $xmlConfig = ObjectManager::getInstance()->get(XmlConfig::class);
        $this->assertInstanceOf(XmlConfig::class, $xmlConfig);
        $componentDefinitions = $xmlConfig->getComponentDefinitions();

        foreach (['shipping', 'billing'] as $addressType) {
            $name = 'loki-checkout.' . $addressType . '.address.postcode';
            $this->assertArrayHasKey($name, $componentDefinitions);
            $this->assertContains('postcode', $componentDefinitions[$name]->getValidators(), $name);
        }
    }

    private function getPostcodeComponent(): ComponentInterface
    {
        $block = $this->createMock(AbstractBlock::class);
        $block->method('getNameInLayout')->willReturn('loki-checkout.shipping.address.postcode');

        $component = $this->createMock(ComponentInterface::class);
        $component->method('getBlock')->willReturn($block);

        return $component;
    }

    private function getPostcodeFormatValidator(): PostcodeFormatValidator
    {
        $addressState = $this->createMock(AddressStateInterface::class);
        $addressState->method('get')->willReturn('ES');

        $addressStateProvider = $this->createMock(AddressStateProvider::class);
        $addressStateProvider->method('getAddressState')->willReturn($addressState);

        $postcodeConfig = ObjectManager::getInstance()->get(ConfigInterface::class);
        $this->assertInstanceOf(ConfigInterface::class, $postcodeConfig);

        return new PostcodeFormatValidator($postcodeConfig, $addressStateProvider);
    }
}
