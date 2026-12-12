<?php

namespace Pelso\OpenAPIValidatorBundle\Tests\Unit\Resolver;

use Pelso\OpenAPIValidatorBundle\Annotation\Validator;
use Pelso\OpenAPIValidatorBundle\Annotation\ValidatorProfile;
use Pelso\OpenAPIValidatorBundle\Exceptions\NonExistingValidatorProfileException;
use Pelso\OpenAPIValidatorBundle\Resolver\ValidatorProfileResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ValidatorProfileResolverTest extends TestCase
{
    /**
     * @param array $configs
     * @return void
     *
     * @throws NonExistingValidatorProfileException
     */
    #[DataProvider('profileDataProvider')]
    public function testInvalidProfileName(array $configs): void
    {
        $resolver = new ValidatorProfileResolver($configs);

        $this->expectException(NonExistingValidatorProfileException::class);

        $validatorProfile = new ValidatorProfile('profile_x2');
        $resolver->resolveAsValidator($validatorProfile);
    }

    /**
     * @param array $configs
     * @return void
     *
     * @throws NonExistingValidatorProfileException
     */
    #[DataProvider('profileDataProvider')]
    public function testValidatorValues(array $configs): void
    {
        $resolver = new ValidatorProfileResolver($configs);
        $validatorProfile = new ValidatorProfile('profile_x1');
        /** @var Validator $validator */
        $validator = $resolver->resolveAsValidator($validatorProfile);

        $this->assertEquals('provider1', $validator->getProviderName());
        $this->assertEquals(['@action1', '@action2'], $validator->getErrorActions());
    }

    public static function profileDataProvider(): array
    {
        return [[[
            'profiles' => [[
                'profile_name' => 'profile_x1',
                'provider_name' => 'provider1',
                'error_message_formatter' => '',
                'error_actions' => [
                    '@action1',
                    '@action2',
                ],
            ]]
        ]]];
    }
}
