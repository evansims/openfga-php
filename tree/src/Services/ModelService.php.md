[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `ModelService.php`

# `src/Services/ModelService.php`

**100.0%** of lines covered: 60 of 60.

[View on GitHub](https://github.com/evansims/openfga-php/blob/8352251b8c127e6a5a3ce16f39105a971ec8e7e1/src/Services/ModelService.php) at `8352251`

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
+    46    73x      }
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
+    90    11x          $validationResult = $this->validateModel($typeDefinitions, $schemaVersion);
     91
+    92    11x          if ($validationResult instanceof FailureInterface) {
+    93     6x              return $validationResult;
     94                 }
     95
+    96     5x          return $this->modelRepository->create($typeDefinitions, $schemaVersion, $conditions);
     97             }
     98
     99             /**
    100              * @inheritDoc
    101              */
    102             #[Override]
    103             public function findModel(
    104                 string $modelId,
    105             ): FailureInterface | SuccessInterface {
+   106    11x          return $this->modelRepository->get($modelId);
    107             }
    108
    109             /**
    110              * @inheritDoc
    111              *
    112              * @throws ClientThrowable          If validation or serialization errors occur
    113              * @throws InvalidArgumentException If message translation parameters are invalid
    114              * @throws ReflectionException      If exception location capture fails
    115              * @throws Throwable                If result unwrapping fails
    116              *
    117              * @return FailureInterface|Success
    118              */
    119             #[Override]
    120             public function getLatestModel(
    121                 StoreInterface | string $store,
    122             ): FailureInterface | SuccessInterface {
+   123    11x          $storeId = is_string($store) ? $store : $store->getId();
+   124    11x          $repository = $this->modelRepository;
    125
+   126    11x          if ($repository instanceof HttpModelRepository && $repository->getStoreId() !== $storeId) {
+   127     2x              return new Failure(ClientError::Validation->exception(context: [
+   128     2x                  'message' => Translator::trans(
+   129     2x                      Messages::MODEL_STORE_MISMATCH,
+   130     2x                      ['expected' => $repository->getStoreId(), 'actual' => $storeId],
+   131     2x                      $this->language,
+   132     2x                  ),
+   133     2x              ]));
    134                 }
    135
+   136     9x          $result = $repository->list(1);
    137
+   138     9x          if ($result instanceof FailureInterface) {
+   139     2x              return $result;
    140                 }
    141
+   142     7x          $response = $result->unwrap();
    143
+   144     7x          if (! $response instanceof ListAuthorizationModelsResponseInterface) {
+   145     1x              return new Failure(ClientError::Serialization->exception(context: [
+   146     1x                  'message' => Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE, [], $this->language),
+   147     1x              ]));
    148                 }
    149
+   150     6x          $model = $response->getModels()->first();
    151
+   152     6x          if (! $model instanceof AuthorizationModelInterface) {
+   153     3x              return new Failure(ClientError::Validation->exception(context: [
+   154     3x                  'message' => Translator::trans(
+   155     3x                      Messages::MODEL_NO_MODELS_IN_STORE,
+   156     3x                      ['store_id' => $storeId],
+   157     3x                      $this->language,
+   158     3x                  ),
+   159     3x              ]));
    160                 }
    161
+   162     3x          return new Success($model);
    163             }
    164
    165             /**
    166              * @inheritDoc
    167              */
    168             #[Override]
    169             public function listModels(
    170                 ?string $continuationToken = null,
    171                 ?int $pageSize = null,
    172             ): FailureInterface | SuccessInterface {
+   173    30x          return $this->modelRepository->list(pageSize: $pageSize, continuationToken: $continuationToken);
    174             }
    175
    176             /**
    177              * @inheritDoc
    178              */
    179             #[Override]
    180             public function validateModel(
    181                 TypeDefinitionsInterface $typeDefinitions,
    182                 SchemaVersion $schemaVersion = SchemaVersion::V1_1,
    183             ): FailureInterface | SuccessInterface {
    184                 try {
+   185    15x              if (0 === $typeDefinitions->count()) {
+   186     6x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::MODEL_TYPE_DEFINITIONS_EMPTY, [], $this->language), ]);
    187                     }
    188
+   189     9x              $typeNames = [];
    190
+   191     9x              foreach ($typeDefinitions as $typeDefinition) {
+   192     9x                  $typeName = $typeDefinition->getType();
    193
+   194     9x                  if (isset($typeNames[$typeName])) {
+   195     2x                      throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::MODEL_DUPLICATE_TYPE, ['type' => $typeName], $this->language), ]);
    196                         }
+   197     9x                  $typeNames[$typeName] = true;
    198                     }
    199
+   200     7x              return new Success(true);
+   201     8x          } catch (Throwable $throwable) {
+   202     8x              return new Failure($throwable);
    203                 }
    204             }
    205         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
