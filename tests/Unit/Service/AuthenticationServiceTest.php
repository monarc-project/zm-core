<?php declare(strict_types=1);
/**
 * @link      https://github.com/monarc-project for the canonical source repository
 * @copyright Copyright (c) 2016-2026 Luxembourg House of Cybersecurity LHC.lu - Licensed under GNU Affero GPL v3
 * @license   MONARC is licensed under GNU Affero General Public License version 3
 */

namespace Monarc\Core\Tests\Unit\Service;

use DateTime;
use DateTimeZone;
use Laminas\Di\Injector;
use Laminas\Di\InjectorInterface;
use Laminas\ServiceManager\ServiceManager;
use Monarc\Core\Adapter\Authentication as AuthenticationAdapter;
use Monarc\Core\Entity\UserSuperClass;
use Monarc\Core\Entity\UserTokenSuperClass;
use Monarc\Core\Scenario\Service\ScenarioAuthenticationService;
use Monarc\Core\Service\AuthenticationService;
use Monarc\Core\Service\ConfigService;
use Monarc\Core\Storage\Authentication as AuthenticationStorage;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** @covers \Monarc\Core\Service\AuthenticationService */
final class AuthenticationServiceTest extends TestCase
{
    /** @dataProvider scenarioRevocationFailures */
    public function testLogoutRemovesLegacyTokenAndRevokesScenarioSessions(bool $revocationFails): void
    {
        $user = $this->createMock(UserSuperClass::class);
        $user->method('getId')->willReturn(42);
        $userToken = $this->createMock(UserTokenSuperClass::class);
        $userToken->method('getUser')->willReturn($user);
        $storage = $this->createMock(AuthenticationStorage::class);
        $storage->method('getUserToken')->with('legacy-token')->willReturn($userToken);
        $storage->expects(self::once())->method('removeUserToken')->with('legacy-token')->willReturn(true);
        $scenarioAuthenticationService = $this->createMock(ScenarioAuthenticationService::class);
        $revocation = $scenarioAuthenticationService->expects(self::once())->method('revokeUserSessions')->with(42);
        if ($revocationFails) {
            $revocation->willThrowException(new RuntimeException('Scenario storage is unavailable.'));
        }

        self::assertTrue($this->service($storage, $scenarioAuthenticationService)->logout(['token' => 'legacy-token']));
    }

    public static function scenarioRevocationFailures(): array
    {
        return ['available' => [false], 'temporarily unavailable' => [true]];
    }

    public function testUnknownTokenDoesNotRevokeAnotherUsersScenarioSessions(): void
    {
        $storage = $this->createMock(AuthenticationStorage::class);
        $storage->method('getUserToken')->willReturn(null);
        $storage->expects(self::never())->method('removeUserToken');
        $scenarioAuthenticationService = $this->createMock(ScenarioAuthenticationService::class);
        $scenarioAuthenticationService->expects(self::never())->method('revokeUserSessions');
        $service = $this->service($storage, $scenarioAuthenticationService);

        self::assertFalse($service->logout(['token' => 'unknown']));
        self::assertFalse($service->logout([]));
    }

    /** @dataProvider tokenValidity */
    public function testOnlyUnexpiredLegacyTokensAreRefreshed(bool $valid): void
    {
        $userToken = $this->createMock(UserTokenSuperClass::class);
        $userToken->method('getDateEnd')->willReturn(
            new DateTime($valid ? '+1 hour' : '-1 hour', new DateTimeZone('UTC'))
        );
        $storage = $this->createMock(AuthenticationStorage::class);
        $storage->method('getUserToken')->with('legacy-token')->willReturn($userToken);
        $storage->expects($valid ? self::once() : self::never())->method('refreshUserToken')->with($userToken);
        $storage->expects($valid ? self::never() : self::once())->method('removeUserToken')->with('legacy-token');

        self::assertSame($valid, $this->service($storage)->checkConnect(['token' => 'legacy-token']));
    }

    public static function tokenValidity(): array
    {
        return ['unexpired' => [true], 'expired' => [false]];
    }

    /** @dataProvider scenarioAuthenticationBindings */
    public function testAuthenticationAutowiringUsesTheCoreDefaultOrOfficeScenarioBinding(bool $officeBinding): void
    {
        $config = require dirname(__DIR__, 3) . '/config/module.config.php';
        $serviceManager = new ServiceManager($config['service_manager']);
        $serviceManager->setService(InjectorInterface::class, new Injector(null, $serviceManager));
        $storage = $this->createMock(AuthenticationStorage::class);
        $userToken = $this->createMock(UserTokenSuperClass::class);
        $user = $this->createMock(UserSuperClass::class);
        $user->method('getId')->willReturn(42);
        $userToken->method('getUser')->willReturn($user);
        $storage->method('getUserToken')->willReturn($userToken);
        $storage->expects(self::once())->method('removeUserToken')->willReturn(true);
        $serviceManager->setService(ConfigService::class, $this->createMock(ConfigService::class));
        $serviceManager->setService(AuthenticationStorage::class, $storage);
        $serviceManager->setService(AuthenticationAdapter::class, $this->createMock(AuthenticationAdapter::class));
        if ($officeBinding) {
            $scenarioAuthenticationService = $this->createMock(ScenarioAuthenticationService::class);
            $scenarioAuthenticationService->expects(self::once())->method('revokeUserSessions')->with(42);
            $serviceManager->setService('office_scenario_authentication', $scenarioAuthenticationService);
            $serviceManager->setAlias(ScenarioAuthenticationService::class, 'office_scenario_authentication');
        }

        $service = $serviceManager->get(AuthenticationService::class);

        self::assertTrue($service->logout(['token' => 'legacy-token']));
    }

    public static function scenarioAuthenticationBindings(): array
    {
        return ['standalone core' => [false], 'office override' => [true]];
    }

    private function service(
        AuthenticationStorage $authenticationStorage,
        ?ScenarioAuthenticationService $scenarioAuthenticationService = null
    ): AuthenticationService {
        return new AuthenticationService(
            $this->createMock(ConfigService::class),
            $authenticationStorage,
            $this->createMock(AuthenticationAdapter::class),
            $scenarioAuthenticationService ?? $this->createMock(ScenarioAuthenticationService::class)
        );
    }
}
