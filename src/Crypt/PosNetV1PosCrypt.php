<?php

/**
 * @license MIT
 */

namespace Mews\Pos\Crypt;

use Mews\Pos\Model\Account\AbstractPosAccount;
use Mews\Pos\Gateway\PosNetV1Pos;

/**
 * @internal
 */
class PosNetV1PosCrypt extends AbstractCrypt
{
    /** @var string */
    protected const HASH_ALGORITHM = 'sha256';

    /** @var string */
    protected const HASH_SEPARATOR = '';

    /**
     * @inheritDoc
     */
    public static function supports(string $gatewayClass): bool
    {
        return PosNetV1Pos::class === $gatewayClass;
    }

    /**
     * {@inheritDoc}
     */
    public function create3DHash(AbstractPosAccount $posAccount, array $formInputs, ?string $txType = null): string
    {
        $hashData = [
            $formInputs['MerchantNo'],
            $formInputs['TerminalNo'],
            // no card data for 3D host payment
            $formInputs['CardNo'] ?? null,
            $formInputs['Cvv'] ?? null,
            $formInputs['ExpiredDate'] ?? null,

            $formInputs['Amount'],
            $posAccount->getSecretKey(),
        ];
        $hashStr  = \implode(static::HASH_SEPARATOR, $hashData);

        return $this->hashString($hashStr);
    }

    /**
     * {@inheritdoc}
     */
    public function check3DHash(AbstractPosAccount $posAccount, array $data): bool
    {
        $actualHash = $this->hashFromParams($posAccount, $data, $data['MacParams'], ':');

        if (!\hash_equals($actualHash, (string) $data['Mac'])) {
            $this->logger->error('hash check failed', [
                'order_id' => $data['OrderId'],
            ]);

            return false;
        }

        $this->logger->debug('hash check is successful', [
            'order_id' => $data['OrderId'],
        ]);

        return true;
    }

    /**
     * @inheritDoc
     */
    public function createHash(AbstractPosAccount $posAccount, array $requestData): string
    {
        /** @var array<string, string> $threeDSecureData */
        $threeDSecureData = $requestData['ThreeDSecureData'];

        $hashData = [
            (string) $requestData['MerchantNo'],
            (string) $requestData['TerminalNo'],
            $threeDSecureData['SecureTransactionId'],
            $threeDSecureData['CavvData'],
            $threeDSecureData['Eci'],
            $threeDSecureData['MdStatus'],
            $posAccount->getSecretKey(),
        ];

        $hashStr = \implode(static::HASH_SEPARATOR, $hashData);

        return $this->hashString($hashStr);
    }
}
