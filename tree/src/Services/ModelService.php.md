[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `ModelService.php`

# `src/Services/ModelService.php`

**100.0%** of lines covered: 60 of 60.

[View on GitHub](https://github.com/evansims/openfga-php/blob/a1facae8b7c2b4e4a88c76ad9fb6703f5464a8f7/src/Services/ModelService.php) at `a1facae`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Services;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
      9         use OpenFGA\{Language, Messages};
     10         use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface};
     11         use OpenFGA\Models\Collections\{ConditionsInterface, TypeDefinitionsInterface};
     12         use OpenFGA\Models\Enums\SchemaVersion;
     13         use OpenFGA\Repositories\{HttpModelRepository, ModelRepositoryInterface};
     14         use OpenFGA\Responses\{GetAuthorizationModelResponseInterface, ListAuthorizationModelsResponseInterface};
     15         use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
     16         use OpenFGA\Translation\Translator;
     17         use Override;
     18         use ReflectionException;
     19         use Throwable;
     20
     21         use function is_string;
     22
     23         /**
     24          * Service implementation for managing OpenFGA authorization models.
     25          *
     26          * Provides business-focused operations for working with authorization models,
     27          * including validation, convenience methods, and enhanced error handling.
     28          * This service abstracts the underlying repository implementation and adds
     29          * value through additional functionality.
     30          *
     31          * @see ModelServiceInterface Service interface
     32          * @see ModelRepositoryInterface Underlying repository
     33          */
     34         final readonly class ModelService implements ModelServiceInterface
     35         {
     36             /**
     37              * Create a new model service instance.
     38              *
     39              * @param ModelRepositoryInterface $modelRepository Repository for model data access
     40              * @param Language                 $language        Language for error messages
     41              */
     42             public function __construct(
     43                 private ModelRepositoryInterface $modelRepository,
     44                 private Language $language = Language::English,
     45             ) {
+    46    52x      }
     47
     48             /**
     49              * @inheritDoc
     50              *
     51              * @throws InvalidArgumentException If message translation parameters are invalid
     52              * @throws ReflectionException      If exception location capture fails
     53              * @throws Throwable                If result unwrapping fails
     54              */
     55             #[Override]
     56             public function cloneModel(
     57                 string $modelId,
     58             ): FailureInterface | SuccessInterface {
+    59     5x          $modelResult = $this->modelRepository->get($modelId);
     60
+    61     5x          if ($modelResult instanceof FailureInterface) {
+    62     1x              return $modelResult;
     63                 }
     64
+    65     4x          $response = $modelResult->unwrap();
     66
+    67     4x          if (! $response instanceof GetAuthorizationModelResponseInterface
+    68     4x              || ! ($sourceModel = $response->getModel()) instanceof AuthorizationModelInterface) {
+    69     2x              return new Failure(ClientError::Serialization->exception(context: [
+    70     2x                  'message' => Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE, [], $this->language),
+    71     2x              ]));
     72                 }
     73
+    74     2x          return $this->modelRepository->create(
+    75     2x              $sourceModel->getTypeDefinitions(),
+    76     2x              $sourceModel->getSchemaVersion(),
+    77     2x              $sourceModel->getConditions(),
+    78     2x          );
     79             }
     80
     81             /**
     82              * @inheritDoc
     83              */
     84             #[Override]
     85             public function createModel(
     86                 TypeDefinitionsInterface $typeDefinitions,
     87                 ?ConditionsInterface $conditions = null,
     88                 SchemaVersion $schemaVersion = SchemaVersion::V1_1,
     89             ): FailureInterface | SuccessInterface {
     90                 // Validate type definitions first
+    91    10x          $validationResult = $this->validateModel($typeDefinitions, $schemaVersion);
     92
+    93    10x          if ($validationResult instanceof FailureInterface) {
+    94     5x              return $validationResult;
     95                 }
     96
     97                 // Delegate to repository for actual creation
+    98     5x          return $this->modelRepository->create($typeDefinitions, $schemaVersion, $conditions);
     99             }
    100
    101             /**
    102              * @inheritDoc
    103              */
    104             #[Override]
    105             public function findModel(
    106                 string $modelId,
    107             ): FailureInterface | SuccessInterface {
    108                 // Delegate to repository for actual retrieval
+   109     6x          return $this->modelRepository->get($modelId);
    110             }
    111
    112             /**
    113              * @inheritDoc
    114              *
    115              * @throws ClientThrowable          If validation or serialization errors occur
    116              * @throws InvalidArgumentException If message translation parameters are invalid
    117              * @throws ReflectionException      If exception location capture fails
    118              * @throws Throwable                If result unwrapping fails
    119              *
    120              * @return FailureInterface|Success
    121              */
    122             #[Override]
    123             public function getLatestModel(
    124                 StoreInterface | string $store,
    125             ): FailureInterface | SuccessInterface {
+   126    11x          $storeId = is_string($store) ? $store : $store->getId();
+   127    11x          $repository = $this->modelRepository;
    128
+   129    11x          if ($repository instanceof HttpModelRepository && $repository->getStoreId() !== $storeId) {
+   130     2x              return new Failure(ClientError::Validation->exception(context: [
+   131     2x                  'message' => Translator::trans(
+   132     2x                      Messages::MODEL_STORE_MISMATCH,
+   133     2x                      ['expected' => $repository->getStoreId(), 'actual' => $storeId],
+   134     2x                      $this->language,
+   135     2x                  ),
+   136     2x              ]));
    137                 }
    138
+   139     9x          $result = $repository->list(1);
    140
+   141     9x          if ($result instanceof FailureInterface) {
+   142     2x              return $result;
    143                 }
    144
+   145     7x          $response = $result->unwrap();
    146
+   147     7x          if (! $response instanceof ListAuthorizationModelsResponseInterface) {
+   148     1x              return new Failure(ClientError::Serialization->exception(context: [
+   149     1x                  'message' => Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE, [], $this->language),
+   150     1x              ]));
    151                 }
    152
+   153     6x          $model = $response->getModels()->first();
    154
+   155     6x          if (! $model instanceof AuthorizationModelInterface) {
+   156     3x              return new Failure(ClientError::Validation->exception(context: [
+   157     3x                  'message' => Translator::trans(
+   158     3x                      Messages::MODEL_NO_MODELS_IN_STORE,
+   159     3x                      ['store_id' => $storeId],
+   160     3x                      $this->language,
+   161     3x                  ),
+   162     3x              ]));
    163                 }
    164
+   165     3x          return new Success($model);
    166             }
    167
    168             /**
    169              * @inheritDoc
    170              */
    171             #[Override]
    172             public function listAllModels(
    173                 ?string $continuationToken = null,
    174                 ?int $pageSize = null,
    175             ): FailureInterface | SuccessInterface {
    176                 // For now, delegate to repository with basic pagination
    177                 // TODO: Implement enhanced pagination handling
+   178    15x          return $this->modelRepository->list(pageSize: $pageSize, continuationToken: $continuationToken);
    179             }
    180
    181             /**
    182              * @inheritDoc
    183              */
    184             #[Override]
    185             public function validateModel(
    186                 TypeDefinitionsInterface $typeDefinitions,
    187                 SchemaVersion $schemaVersion = SchemaVersion::V1_1,
    188             ): FailureInterface | SuccessInterface {
    189                 try {
    190                     // Basic validation
+   191    14x              if (0 === $typeDefinitions->count()) {
+   192     5x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::MODEL_TYPE_DEFINITIONS_EMPTY, [], $this->language), ]);
    193                     }
    194
    195                     // Check for duplicate type names
+   196     9x              $typeNames = [];
    197
+   198     9x              foreach ($typeDefinitions as $typeDefinition) {
+   199     9x                  $typeName = $typeDefinition->getType();
    200
+   201     9x                  if (isset($typeNames[$typeName])) {
+   202     2x                      throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::MODEL_DUPLICATE_TYPE, ['type' => $typeName], $this->language), ]);
    203                         }
+   204     9x                  $typeNames[$typeName] = true;
    205                     }
    206
    207                     // Additional validation could be added here
    208                     // For now, we'll rely on the server validation when creating
    209
+   210     7x              return new Success(true);
+   211     7x          } catch (Throwable $throwable) {
+   212     7x              return new Failure($throwable);
    213                 }
    214             }
    215         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
