[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Repositories](README.md) / `HttpModelRepository.php`

# `src/Repositories/HttpModelRepository.php`

**100.0%** of lines covered: 52 of 52.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Repositories/HttpModelRepository.php) at `693d5ea`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Repositories;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
      9         use OpenFGA\Messages;
     10         use OpenFGA\Models\Collections\{ConditionsInterface, TypeDefinitionsInterface};
     11         use OpenFGA\Models\Enums\SchemaVersion;
     12         use OpenFGA\Requests\{CreateAuthorizationModelRequest, GetAuthorizationModelRequest, ListAuthorizationModelsRequest};
     13         use OpenFGA\Responses\{CreateAuthorizationModelResponse, GetAuthorizationModelResponse, ListAuthorizationModelsResponse};
     14         use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
     15         use OpenFGA\Schemas\SchemaValidatorInterface;
     16         use OpenFGA\Services\HttpServiceInterface;
     17         use OpenFGA\Translation\Translator;
     18         use Override;
     19         use Psr\Http\Message\RequestInterface;
     20         use ReflectionException;
     21         use Throwable;
     22
     23         use function max;
     24         use function min;
     25
     26         /**
     27          * HTTP implementation of the model repository.
     28          *
     29          * This repository handles authorization model operations via HTTP requests to the OpenFGA API.
     30          * It converts domain objects to API requests, sends them via the HTTP service,
     31          * and transforms responses back to domain objects. Supports creating, retrieving,
     32          * and listing authorization models within a store.
     33          *
     34          * Authorization models define the permission structure for your application - the types
     35          * of objects, the relationships between them, and the rules that govern access. Models
     36          * are immutable once created; to update permissions, you create a new model version.
     37          *
     38          * @see ModelRepositoryInterface For the domain contract
     39          * @see https://openfga.dev/docs/api#/Authorization%20Models Authorization model operations documentation
     40          */
     41         final readonly class HttpModelRepository implements ModelRepositoryInterface
     42         {
     43             private const int MAX_PAGE_SIZE = 100;
     44
     45             /**
     46              * @param HttpServiceInterface     $httpService Service for making HTTP requests
     47              * @param SchemaValidatorInterface $validator   Validator for API responses
     48              * @param string                   $storeId     The store ID for model operations
     49              *
     50              * @throws ClientThrowable          If the store ID is empty
     51              * @throws InvalidArgumentException If message translation parameters are invalid
     52              * @throws ReflectionException      If exception location capture fails
     53              */
     54             public function __construct(
     55                 private HttpServiceInterface $httpService,
     56                 private SchemaValidatorInterface $validator,
     57                 private string $storeId,
     58             ) {
+    59    70x          if ('' === $this->storeId) {
+    60     6x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     61                 }
     62             }
     63
     64             /**
     65              * @inheritDoc
     66              */
     67             #[Override]
     68             public function create(
     69                 TypeDefinitionsInterface $typeDefinitions,
     70                 SchemaVersion $schemaVersion = SchemaVersion::V1_1,
     71                 ?ConditionsInterface $conditions = null,
     72             ): FailureInterface | SuccessInterface {
     73                 try {
+    74     4x              $request = new CreateAuthorizationModelRequest(
+    75     4x                  store: $this->storeId,
+    76     4x                  typeDefinitions: $typeDefinitions,
+    77     4x                  schemaVersion: $schemaVersion,
+    78     4x                  conditions: $conditions,
+    79     4x              );
     80
+    81     4x              $response = $this->httpService->send($request);
     82
+    83     2x              $lastRequest = $this->httpService->getLastRequest();
     84
+    85     2x              if (! $lastRequest instanceof RequestInterface) {
     86                         throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request']);
     87                     }
     88
+    89     2x              $createResponse = CreateAuthorizationModelResponse::fromResponse(
+    90     2x                  $response,
+    91     2x                  $lastRequest,
+    92     2x                  $this->validator,
+    93     2x              );
     94
     95                     // Return the create response which contains the model ID
+    96     1x              return new Success($createResponse);
+    97     3x          } catch (Throwable $throwable) {
+    98     3x              return new Failure($throwable);
     99                 }
    100             }
    101
    102             /**
    103              * @inheritDoc
    104              */
    105             #[Override]
    106             public function get(string $modelId): FailureInterface | SuccessInterface
    107             {
    108                 try {
+   109    13x              $request = new GetAuthorizationModelRequest(
+   110    13x                  store: $this->storeId,
+   111    13x                  model: $modelId,
+   112    13x              );
    113
+   114    13x              $response = $this->httpService->send($request);
    115
+   116    10x              $lastRequest = $this->httpService->getLastRequest();
    117
+   118    10x              if (! $lastRequest instanceof RequestInterface) {
    119                         throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request']);
    120                     }
    121
+   122    10x              $getResponse = GetAuthorizationModelResponse::fromResponse(
+   123    10x                  $response,
+   124    10x                  $lastRequest,
+   125    10x                  $this->validator,
+   126    10x              );
    127
    128                     // Return the full response object which contains the model data
+   129     3x              return new Success($getResponse);
+   130    10x          } catch (Throwable $throwable) {
+   131    10x              return new Failure($throwable);
    132                 }
    133             }
    134
    135             /**
    136              * Get the ID of the store this repository works with.
    137              *
    138              * Every request the repository sends goes to this store, so a caller can
    139              * check it before acting on a store ID it was given.
    140              *
    141              * @return string The store ID (for example '01HVMMBCMGZNT3SED4Z17ECXCA')
    142              */
    143             public function getStoreId(): string
    144             {
+   145     6x          return $this->storeId;
    146             }
    147
    148             /**
    149              * @inheritDoc
    150              */
    151             #[Override]
    152             public function list(?int $pageSize = null, ?string $continuationToken = null): FailureInterface | SuccessInterface
    153             {
    154                 try {
    155                     // Normalize page size to be within allowed bounds
+   156    23x              $pageSize = null !== $pageSize ? max(1, min($pageSize, self::MAX_PAGE_SIZE)) : null;
    157
+   158    23x              $request = new ListAuthorizationModelsRequest(
+   159    23x                  store: $this->storeId,
+   160    23x                  continuationToken: $continuationToken,
+   161    23x                  pageSize: $pageSize,
+   162    23x              );
    163
+   164    22x              $response = $this->httpService->send($request);
    165
+   166    17x              $lastRequest = $this->httpService->getLastRequest();
    167
+   168    17x              if (! $lastRequest instanceof RequestInterface) {
    169                         throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request']);
    170                     }
    171
+   172    17x              $listResponse = ListAuthorizationModelsResponse::fromResponse(
+   173    17x                  $response,
+   174    17x                  $lastRequest,
+   175    17x                  $this->validator,
+   176    17x              );
    177
    178                     // Return the full response object which includes both models and continuation token
+   179    14x              return new Success($listResponse);
+   180     9x          } catch (Throwable $throwable) {
+   181     9x              return new Failure($throwable);
    182                 }
    183             }
    184         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
