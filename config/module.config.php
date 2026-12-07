<?php declare(strict_types=1);
/**
 * @link      https://github.com/monarc-project for the canonical source repository
 * @copyright Copyright (c) 2016-2026 Luxembourg House of Cybersecurity LHC.lu - Licensed under GNU Affero GPL v3
 * @license   MONARC is licensed under GNU Affero General Public License version 3
 */

use Psr\Container\ContainerInterface;
use Doctrine\Persistence\Mapping\Driver\MappingDriverChain;
use Doctrine\ORM\Mapping\Driver\AttributeDriver;
use Monarc\Core\Adapter\Authentication as AdapterAuthentication;
use Monarc\Core\Controller;
use Monarc\Core\Service\Helper\ScalesCacheHelper;
use Monarc\Core\Scenario;
use Monarc\Core\Service;
use Monarc\Core\Storage\Authentication as StorageAuthentication;
use Monarc\Core\Validator\FieldValidator\LanguageValidator;
use Monarc\Core\Validator\InputValidator;
use Ramsey\Uuid\Doctrine\UuidType;
use Laminas\Di\Container\AutowireFactory;
use Monarc\Core\Table;
use Laminas\ServiceManager\AbstractFactory\ReflectionBasedAbstractFactory;
use Laminas\ServiceManager\Factory\InvokableFactory;
use Laminas\ServiceManager\Proxy\LazyServiceFactory;

$env = getenv('APPLICATION_ENV') ?: 'production';
$dataPath = './data';
if (defined('DATA_PATH')) {
    $dataPath = DATA_PATH;
} elseif (!empty(getenv('APP_CONF_DIR'))) {
    $dataPath = getenv('APP_CONF_DIR') . '/data';
}

return [
    'doctrine' => [
        'configuration' => [
            'orm_default' => [
                'types' => [
                    UuidType::NAME => UuidType::class,
                ]
            ]
        ],
        'driver' => [
            'Monarc_core_driver' => [
                'class' => AttributeDriver::class,
                'paths' => [__DIR__ . '/../src/Entity'],
            ],
            'orm_default' => [
                'drivers' => [
                    'Monarc\Core\Entity' => 'Monarc_core_driver',
                ],
            ],
            'Monarc_cli_driver' => [
                'class' => AttributeDriver::class,
                'paths' => [__DIR__ . '/../src/Entity'],
            ],
            'orm_cli' => [
                'class' => MappingDriverChain::class,
                'drivers' => [
                    'Monarc\Core\Entity' => 'Monarc_cli_driver',
                ],
            ],
            'Monarc_cli_fo_driver' => [
                'class' => AttributeDriver::class,
                'paths' => [__DIR__ . '/../src/Entity'],
            ],
            'orm_cli_fo' => [
                'class' => MappingDriverChain::class,
                'drivers' => [
                    'Monarc\Core\Entity' => 'Monarc_cli_fo_driver',
                ],
            ],
        ],
    ],

    'router' => [
        'routes' => [
            'monarc' => [
                'type' => 'literal',
                'verb' => 'get',
                'options' => [
                    'route' => '/',
                    'defaults' => [
                        'controller' => Controller\IndexController::class,
                        'action' => 'index',
                    ],
                ],
            ],

            'auth' => [
                'type' => 'segment',
                'options' => [
                    'route' => '/auth[/:id]',
                    'constraints' => [
                        'id' => '.+',
                    ],
                    'defaults' => [
                        'controller' => Controller\AuthenticationController::class,
                    ],
                ],
            ],
        ],
    ],

    'view_manager' => [
        'strategies' => [
            'ViewJsonStrategy',
        ],
    ],
    'controllers' => [
        'factories' => [
            Controller\IndexController::class => InvokableFactory::class,
            Controller\AuthenticationController::class => AutowireFactory::class,
        ],
    ],
    'service_manager' => [
        'invokables' => [
        ],
        'factories' => [
            Scenario\Feature\ScenarioCapability::class => static function (
                ContainerInterface $container
            ): Scenario\Feature\ScenarioCapability {
                $config = $container->get('Config');
                $capability = new Scenario\Feature\ScenarioCapability($config['scenario'] ?? []);
                /* Validate the final application configuration before a Scenario route can choose an identity flow. */
                $capability->identityMode();

                return $capability;
            },
            Scenario\Service\ScenarioAuthenticationService::class =>
            static function (): Scenario\Service\ScenarioAuthenticationService {
                return new Scenario\Service\NullScenarioAuthenticationService();
            },

            /* Services. */
            Service\HistoricalService::class => AutowireFactory::class,
            Service\AmvService::class => AutowireFactory::class,
            Service\AnrService::class => AutowireFactory::class,
            Service\UserRoleService::class => AutowireFactory::class,
            Service\UserProfileService::class => AutowireFactory::class,
            Service\AuthenticationService::class => AutowireFactory::class,
            Service\AnrInstanceMetadataFieldService::class => AutowireFactory::class,
            Service\AssetService::class => AutowireFactory::class,
            Service\ConfigService::class => ReflectionBasedAbstractFactory::class,
            Service\InstanceService::class => AutowireFactory::class,
            Service\InstanceRiskService::class => AutowireFactory::class,
            Service\InstanceRiskOpService::class => AutowireFactory::class,
            Service\InstanceConsequenceService::class => AutowireFactory::class,
            Service\MailService::class => AutowireFactory::class,
            Service\ModelService::class => AutowireFactory::class,
            Service\MeasureLinkService::class => AutowireFactory::class,
            Service\MeasureService::class => AutowireFactory::class,
            Service\ObjectService::class => AutowireFactory::class,
            Service\ObjectCategoryService::class => AutowireFactory::class,
            Service\ObjectObjectService::class => AutowireFactory::class,
            Service\PasswordService::class => AutowireFactory::class,
            Service\RiskSourceService::class => AutowireFactory::class,
            Service\ReassessmentTriggerService::class => AutowireFactory::class,
            Service\ScaleService::class => AutowireFactory::class,
            Service\ScaleCommentService::class => AutowireFactory::class,
            Service\ScaleImpactTypeService::class => AutowireFactory::class,
            Service\SoaCategoryService::class => AutowireFactory::class,
            Service\ThemeService::class => AutowireFactory::class,
            Service\ThreatService::class => AutowireFactory::class,
            Service\UserService::class => ReflectionBasedAbstractFactory::class,
            Service\VulnerabilityService::class => AutowireFactory::class,
            Service\OperationalRiskScaleService::class => AutowireFactory::class,
            Service\OperationalRiskScaleCommentService::class => AutowireFactory::class,
            Service\RolfRiskService::class => AutowireFactory::class,
            Service\RolfTagService::class => AutowireFactory::class,
            Service\ReferentialService::class => AutowireFactory::class,
            Service\SoaScaleCommentService::class => AutowireFactory::class,
            Service\QuestionService::class => AutowireFactory::class,
            Service\QuestionChoiceService::class => AutowireFactory::class,
            Service\GuideService::class => AutowireFactory::class,
            Service\DeliveriesModelsService::class => AutowireFactory::class,
            Service\GuideItemService::class => AutowireFactory::class,
            Service\Export\ObjectExportService::class => AutowireFactory::class,

            /* Table classes */
            Table\HistoricalTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\DeliveriesModelsTable::class => Table\Factory\ClientEntityManagerFactory::class,
            Table\ActionHistoryTable::class => Table\Factory\ClientEntityManagerFactory::class,
            Table\AnrInstanceMetadataFieldTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\AnrTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\AmvTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\AssetTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\InstanceTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\InstanceConsequenceTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\InstanceRiskTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\InstanceRiskOpTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\ModelTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\MonarcObjectTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\MeasureTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\ObjectCategoryTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\ObjectObjectTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\OperationalRiskScaleTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\OperationalRiskScaleTypeTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\OperationalRiskScaleCommentTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\OperationalInstanceRiskScaleTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\PasswordTokenTable::class => Table\Factory\ClientEntityManagerFactory::class,
            Table\ReassessmentTriggerTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\ReferentialTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\RiskSourceTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\RolfTagTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\RolfRiskTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\ScaleTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\ScaleCommentTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\ScaleImpactTypeTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\SoaCategoryTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\SoaScaleCommentTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\ThemeTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\ThreatTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\UserTable::class => Table\Factory\ClientEntityManagerFactory::class,
            Table\UserTokenTable::class => Table\Factory\ClientEntityManagerFactory::class,
            Table\VulnerabilityTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Scenario\Table\PackageSourceTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Scenario\Table\CatalogTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\QuestionTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\QuestionChoiceTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\GuideTable::class => Table\Factory\CoreEntityManagerFactory::class,
            Table\GuideItemTable::class => Table\Factory\CoreEntityManagerFactory::class,

            /* Authentication */
            StorageAuthentication::class => ReflectionBasedAbstractFactory::class,
            AdapterAuthentication::class => AutowireFactory::class,
            Service\ConnectedUserService::class => AutowireFactory::class,
            /* Translation */
            Service\TranslateService::class => Service\TranslateServiceFactory::class,

            InputValidator\Guide\GuideDataInputValidator::class => ReflectionBasedAbstractFactory::class,
            InputValidator\Guide\GuideItemDataInputValidator::class => ReflectionBasedAbstractFactory::class,
            InputValidator\Question\QuestionDataInputValidator::class => ReflectionBasedAbstractFactory::class,
            InputValidator\Question\QuestionChoiceDataInputValidator::class => ReflectionBasedAbstractFactory::class,
            InputValidator\DeliveryModel\DeliveryModelDataInputValidator::class
                => ReflectionBasedAbstractFactory::class,
            /* Validators */
            InputValidator\InputValidationTranslator::class => ReflectionBasedAbstractFactory::class,
            InputValidator\User\PostUserDataInputValidator::class => ReflectionBasedAbstractFactory::class,
            InputValidator\Model\PostModelDataInputValidator::class => ReflectionBasedAbstractFactory::class,
            InputValidator\Asset\PostAssetDataInputValidator::class => static function (
                ContainerInterface $container
            ) {
                return new InputValidator\Asset\PostAssetDataInputValidator(
                    $container->get('config'),
                    $container->get(InputValidator\InputValidationTranslator::class),
                    $container->get(Table\AssetTable::class)
                );
            },
            InputValidator\Threat\PostThreatDataInputValidator::class => static function (
                ContainerInterface $container
            ) {
                return new InputValidator\Threat\PostThreatDataInputValidator(
                    $container->get('config'),
                    $container->get(InputValidator\InputValidationTranslator::class),
                    $container->get(Table\ThreatTable::class)
                );
            },
            InputValidator\Vulnerability\PostVulnerabilityDataInputValidator::class => static function (
                ContainerInterface $container
            ) {
                return new InputValidator\Vulnerability\PostVulnerabilityDataInputValidator(
                    $container->get('config'),
                    $container->get(InputValidator\InputValidationTranslator::class),
                    $container->get(Table\VulnerabilityTable::class)
                );
            },
            InputValidator\Amv\PostAmvDataInputValidator::class => ReflectionBasedAbstractFactory::class,
            InputValidator\Theme\PostThemeDataInputValidator::class => ReflectionBasedAbstractFactory::class,
            InputValidator\Object\PostObjectDataInputValidator::class => ReflectionBasedAbstractFactory::class,
            InputValidator\ObjectCategory\PostObjectCategoryDataInputValidator::class =>
                ReflectionBasedAbstractFactory::class,
            LanguageValidator::class => ReflectionBasedAbstractFactory::class,
            InputValidator\ObjectComposition\CreateDataInputValidator::class => ReflectionBasedAbstractFactory::class,
            InputValidator\ObjectComposition\MovePositionDataInputValidator::class =>
                ReflectionBasedAbstractFactory::class,
            InputValidator\Instance\CreateInstanceDataInputValidator::class => ReflectionBasedAbstractFactory::class,
            InputValidator\Instance\UpdateInstanceDataInputValidator::class => ReflectionBasedAbstractFactory::class,
            InputValidator\Instance\PatchInstanceDataInputValidator::class => ReflectionBasedAbstractFactory::class,
            InputValidator\InstanceConsequence\PatchConsequenceDataInputValidator::class =>
                ReflectionBasedAbstractFactory::class,
            InputValidator\InstanceRisk\UpdateInstanceRiskDataInputValidator::class =>
                ReflectionBasedAbstractFactory::class,
            InputValidator\InstanceRiskOp\PatchInstanceRiskOpDataInputValidator::class =>
                ReflectionBasedAbstractFactory::class,
            InputValidator\InstanceRiskOp\UpdateInstanceRiskOpDataInputValidator::class =>
                ReflectionBasedAbstractFactory::class,
            InputValidator\Anr\PatchThresholdsDataInputValidator::class => ReflectionBasedAbstractFactory::class,
            InputValidator\Profile\PatchProfileDataInputValidator::class => ReflectionBasedAbstractFactory::class,
            InputValidator\Scale\UpdateScalesDataInputValidator::class => ReflectionBasedAbstractFactory::class,
            InputValidator\MeasureLink\PostMeasureLinkDataInputValidator::class =>
                ReflectionBasedAbstractFactory::class,
            InputValidator\Measure\PostMeasureDataInputValidator::class => static function (
                ContainerInterface $container
            ) {
                return new InputValidator\Measure\PostMeasureDataInputValidator(
                    $container->get('config'),
                    $container->get(InputValidator\InputValidationTranslator::class),
                    $container->get(Table\MeasureTable::class)
                );
            },
            InputValidator\Measure\UpdateMeasureDataInputValidator::class => static function (
                ContainerInterface $container
            ) {
                return new InputValidator\Measure\UpdateMeasureDataInputValidator(
                    $container->get('config'),
                    $container->get(InputValidator\InputValidationTranslator::class),
                    $container->get(Table\MeasureTable::class)
                );
            },
            InputValidator\SoaCategory\PostSoaCategoryDataInputValidator::class =>
                ReflectionBasedAbstractFactory::class,
            InputValidator\Referential\PostReferentialDataInputValidator::class =>
                ReflectionBasedAbstractFactory::class,
            InputValidator\ReassessmentTrigger\PostReassessmentTriggerDataInputValidator::class =>
                ReflectionBasedAbstractFactory::class,
            InputValidator\ReassessmentTrigger\PatchReassessmentTriggerDataInputValidator::class =>
                ReflectionBasedAbstractFactory::class,
            InputValidator\RiskSource\PostRiskSourceDataInputValidator::class =>
                ReflectionBasedAbstractFactory::class,
            InputValidator\RiskSource\PatchRiskSourceDataInputValidator::class =>
                ReflectionBasedAbstractFactory::class,
            InputValidator\RolfTag\PostRolfTagDataInputValidator::class => static function (
                ContainerInterface $container
            ) {
                return new InputValidator\RolfTag\PostRolfTagDataInputValidator(
                    $container->get('config'),
                    $container->get(InputValidator\InputValidationTranslator::class),
                    $container->get(Table\RolfTagTable::class)
                );
            },
            InputValidator\RolfRisk\PostRolfRiskDataInputValidator::class => static function (
                ContainerInterface $container
            ) {
                return new InputValidator\RolfRisk\PostRolfRiskDataInputValidator(
                    $container->get('config'),
                    $container->get(InputValidator\InputValidationTranslator::class),
                    $container->get(Table\RolfRiskTable::class)
                );
            },

            ScalesCacheHelper::class => AutowireFactory::class,
        ],
        'lazy_services' => [
            'class_map' => [
                Table\UserTokenTable::class => Table\UserTokenTable::class,
                Service\AssetService::class => Service\AssetService::class,
                Service\ThreatService::class => Service\ThreatService::class,
                Service\VulnerabilityService::class => Service\VulnerabilityService::class,
                Service\InstanceService::class => Service\InstanceService::class,
                Service\AmvService::class => Service\AmvService::class,
            ],
            'proxies_target_dir' => $dataPath . '/LazyServices/Proxy',
            'write_proxy_files' => $env === 'production',
        ],
        'delegators' => [
            Table\UserTokenTable::class => [
                LazyServiceFactory::class,
            ],
            Service\AssetService::class => [
                LazyServiceFactory::class,
            ],
            Service\ThreatService::class => [
                LazyServiceFactory::class,
            ],
            Service\InstanceService::class => [
                LazyServiceFactory::class,
            ],
            Service\AmvService::class => [
                LazyServiceFactory::class,
            ],
        ],
    ],

    'monarc' => [
        'ttl' => 20, // Authentication tokens lifetime.
        'doctrineLog' => false, // enable doctrine log (data/log/date('Y-m-d')-doctrine.log)
    ],

    'scenario' => [
        'enabled' => false,
    ],

    'permissions' => [
        'monarc',
        'auth',
        'monarc_api_admin_passwords',
        'monarc_api_config',
        'scenario_v1_health',
        'scenario_v1_ready',
    ],

    'defaultLanguageIndex' => 1,
];
