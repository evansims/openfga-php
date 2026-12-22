[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `StoreService.php`

# `src/Services/StoreService.php`

**100.0%** of lines covered: 98 of 98.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Services/StoreService.php) at `693d5ea`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-22 | no change | 100.0% | [#192 fix: harden the SDK against hostile servers and credential exposure](https://github.com/evansims/openfga-php/pull/192) |
| 2026-12-17 | no change | 100.0% | [#168 fix: keep the server's details when a store is not found](https://github.com/evansims/openfga-php/pull/168) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Services;
      6
      7         use const FNM_CASEFOLD;
      8
      9         use InvalidArgumentException;
     10         use OpenFGA\Exceptions\{ClientError, ClientThrowable, NetworkError, NetworkException};
     11         use OpenFGA\Messages;
     12         use OpenFGA\Models\Collections\Stores;
     13         use OpenFGA\Models\Store;
     14         use OpenFGA\Network\ContinuationTokens;
     15         use OpenFGA\Repositories\StoreRepositoryInterface;
     16         use OpenFGA\Responses\ListStoresResponse;
     17         use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
     18         use OpenFGA\Translation\Translator;
     19         use Override;
     20         use ReflectionException;
     21         use Throwable;
     22
     23         use function fnmatch;
     24         use function mb_strlen;
     25         use function sprintf;
     26         use function trim;
     27
     28         /**
     29          * Service implementation for high-level store operations.
     30          *
     31          * This service provides business-focused abstractions over the StoreRepository,
     32          * adding validation, convenience methods, and enhanced error messages. It handles
     33          * common store management patterns while maintaining consistency with the SDK's
     34          * Result pattern for error handling.
     35          *
     36          * The service is designed to simplify store operations for application developers
     37          * by providing intuitive methods that handle edge cases and provide clear feedback.
     38          *
     39          * @see StoreServiceInterface For the complete API specification
     40          * @see https://openfga.dev/docs/api#/Stores Store management documentation
     41          */
     42         final readonly class StoreService implements StoreServiceInterface
     43         {
     44             /**
     45              * Maximum allowed length for store names.
     46              */
     47             private const int MAX_STORE_NAME_LENGTH = 256;
     48
     49             /**
     50              * The error code the server sends with a 404 for a store that does not exist; any other 404,
     51              * such as one from a wrong base URL or a proxy, is not a missing store.
     52              */
     53             private const string STORE_NOT_FOUND_CODE = 'store_id_not_found';
     54
     55             /**
     56              * Create a new store service instance.
     57              *
     58              * @param StoreRepositoryInterface $storeRepository The repository for store operations
     59              */
     60             public function __construct(
     61                 private StoreRepositoryInterface $storeRepository,
     62             ) {
+    63   309x      }
     64
     65             /**
     66              * @inheritDoc
     67              *
     68              * @throws ClientThrowable          If validation or serialization errors occur
     69              * @throws InvalidArgumentException If message translation parameters are invalid
     70              * @throws ReflectionException      If exception location capture fails
     71              * @throws Throwable                If result unwrapping fails
     72              */
     73             #[Override]
     74             public function createStore(string $name): FailureInterface | SuccessInterface
     75             {
+    76    12x          $name = trim($name);
     77
     78                 // Validate store name
+    79    12x          if ('' === $name) {
+    80     1x              return new Failure(
+    81     1x                  ClientError::Validation->exception(
+    82     1x                      context: ['message' => Translator::trans(Messages::STORE_NAME_REQUIRED)],
+    83     1x                  ),
+    84     1x              );
     85                 }
     86
+    87    11x          if (self::MAX_STORE_NAME_LENGTH < mb_strlen($name)) {
+    88     1x              return new Failure(
+    89     1x                  ClientError::Validation->exception(
+    90     1x                      context: [
+    91     1x                          'message' => sprintf(
+    92     1x                              Translator::trans(Messages::STORE_NAME_TOO_LONG),
+    93     1x                              self::MAX_STORE_NAME_LENGTH,
+    94     1x                              mb_strlen($name),
+    95     1x                          ),
+    96     1x                      ],
+    97     1x                  ),
+    98     1x              );
     99                 }
    100
+   101    10x          $result = $this->storeRepository->create($name);
    102
+   103    10x          return $result instanceof FailureInterface || $result instanceof SuccessInterface ? $result : new Failure(ClientError::Serialization->exception(context: ['message' => 'Unexpected result type']));
    104             }
    105
    106             /**
    107              * @inheritDoc
    108              *
    109              * @throws ClientThrowable          If validation or serialization errors occur
    110              * @throws InvalidArgumentException If message translation parameters are invalid
    111              * @throws ReflectionException      If exception location capture fails
    112              * @throws Throwable                If result unwrapping fails
    113              */
    114             #[Override]
    115             public function deleteStore(string $storeId, bool $confirmExists = true): FailureInterface | SuccessInterface
    116             {
+   117     8x          if ($confirmExists) {
+   118     7x              $findResult = $this->findStore($storeId);
    119
+   120     7x              if ($findResult instanceof FailureInterface) {
+   121     6x                  return $findResult;
    122                     }
    123                 }
    124
+   125     2x          $result = $this->storeRepository->delete($storeId);
    126
+   127     2x          return $result instanceof FailureInterface || $result instanceof SuccessInterface ? $result : new Failure(ClientError::Serialization->exception(context: ['message' => 'Unexpected result type']));
    128             }
    129
    130             /**
    131              * @inheritDoc
    132              *
    133              * @throws ClientThrowable          If validation or serialization errors occur
    134              * @throws InvalidArgumentException If message translation parameters are invalid
    135              * @throws ReflectionException      If exception location capture fails
    136              * @throws Throwable                If result unwrapping fails
    137              */
    138             #[Override]
    139             public function findStore(string $storeId): FailureInterface | SuccessInterface
    140             {
+   141    34x          $result = $this->storeRepository->get($storeId);
    142
+   143    34x          $finalResult = $result instanceof FailureInterface || $result instanceof SuccessInterface ? $result : new Failure(ClientError::Serialization->exception(context: ['message' => 'Unexpected result type']));
    144
+   145    34x          $recoveredResult = $finalResult->recover(static function (Throwable $error) use ($storeId): Failure {
    146                     if (
+   147    32x                  ! $error instanceof NetworkException
+   148    32x                  || NetworkError::UndefinedEndpoint !== $error->kind()
+   149    32x                  || self::STORE_NOT_FOUND_CODE !== ($error->context()['code'] ?? null)
    150                     ) {
+   151    28x                  return new Failure($error);
    152                     }
    153
+   154     4x              return new Failure(
+   155     4x                  NetworkError::UndefinedEndpoint->exception(
+   156     4x                      request: $error->request(),
+   157     4x                      response: $error->response(),
+   158     4x                      context: [
+   159     4x                          ...$error->context(),
+   160     4x                          'message' => sprintf(Translator::trans(Messages::STORE_NOT_FOUND), $storeId),
+   161     4x                      ],
+   162     4x                      prev: $error,
+   163     4x                  ),
+   164     4x              );
+   165    34x          });
    166
+   167    34x          return $recoveredResult instanceof FailureInterface || $recoveredResult instanceof SuccessInterface ? $recoveredResult : new Failure(ClientError::Serialization->exception(context: ['message' => 'Unexpected result type']));
    168             }
    169
    170             /**
    171              * @inheritDoc
    172              *
    173              * @throws ClientThrowable          If validation or serialization errors occur
    174              * @throws InvalidArgumentException If message translation parameters are invalid
    175              * @throws ReflectionException      If exception location capture fails
    176              * @throws Throwable                If result unwrapping fails
    177              */
    178             #[Override]
    179             public function findStoresByName(string $pattern, ?int $maxItems = null): FailureInterface | SuccessInterface
    180             {
+   181     4x          $listResult = $this->listAllStores();
    182
+   183     4x          if ($listResult instanceof FailureInterface) {
+   184     1x              return $listResult;
    185                 }
    186
+   187     3x          $stores = $listResult->unwrap();
    188
+   189     3x          if (! $stores instanceof Stores) {
    190                     return new Failure(
    191                         ClientError::Serialization->exception(
    192                             context: ['message' => Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE)],
    193                         ),
    194                     );
    195                 }
    196
+   197     3x          $matchingStores = new Stores;
+   198     3x          $itemsFound = 0;
    199
+   200     3x          foreach ($stores as $store) {
    201                     // Use fnmatch for wildcard pattern matching
+   202     3x              if (fnmatch($pattern, $store->getName(), FNM_CASEFOLD)) {
+   203     3x                  if (null !== $maxItems && $itemsFound >= $maxItems) {
+   204     1x                      break;
    205                         }
    206
+   207     3x                  $matchingStores->add($store);
+   208     3x                  ++$itemsFound;
    209                     }
    210                 }
    211
+   212     3x          return new Success($matchingStores);
    213             }
    214
    215             /**
    216              * @inheritDoc
    217              *
    218              * @throws ClientThrowable          If validation or serialization errors occur
    219              * @throws InvalidArgumentException If message translation parameters are invalid
    220              * @throws ReflectionException      If exception location capture fails
    221              * @throws Throwable                If result unwrapping fails
    222              */
    223             #[Override]
    224             public function getOrCreateStore(string $name): FailureInterface | SuccessInterface
    225             {
+   226     3x          $name = trim($name);
    227
    228                 // First, try to find an existing store with this name
+   229     3x          $listResult = $this->listAllStores();
    230
+   231     3x          if ($listResult instanceof FailureInterface) {
+   232     1x              return $listResult;
    233                 }
    234
+   235     2x          $stores = $listResult->unwrap();
    236
+   237     2x          if (! $stores instanceof Stores) {
    238                     return new Failure(
    239                         ClientError::Serialization->exception(
    240                             context: ['message' => Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE)],
    241                         ),
    242                     );
    243                 }
    244
    245                 // Look for a store with the exact name
+   246     2x          foreach ($stores as $store) {
+   247     2x              if ($store->getName() === $name) {
+   248     1x                  return new Success($store);
    249                     }
    250                 }
    251
    252                 // No existing store found, create a new one
+   253     1x          return $this->createStore($name);
    254             }
    255
    256             /**
    257              * @inheritDoc
    258              *
    259              * @throws ClientThrowable          If validation or serialization errors occur
    260              * @throws InvalidArgumentException If message translation parameters are invalid
    261              * @throws ReflectionException      If exception location capture fails
    262              * @throws Throwable                If result unwrapping fails
    263              */
    264             #[Override]
    265             public function listAllStores(?int $maxItems = null): FailureInterface | SuccessInterface
    266             {
+   267    21x          $allStores = new Stores;
+   268    21x          $continuationToken = null;
+   269    21x          $itemsRetrieved = 0;
+   270    21x          $tokens = new ContinuationTokens;
    271
+   272    21x          while (true) {
+   273    21x              $result = $this->storeRepository->list($continuationToken);
    274
+   275    21x              if ($result instanceof FailureInterface) {
    276                         return $result;
    277                     }
    278
+   279    21x              $response = $result->unwrap();
    280
+   281    21x              if (! $response instanceof ListStoresResponse) {
    282                         return new Failure(
    283                             ClientError::Serialization->exception(
    284                                 context: ['message' => Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE)],
    285                             ),
    286                         );
    287                     }
    288
+   289    21x              foreach ($response->getStores() as $store) {
+   290    16x                  if (null !== $maxItems && $itemsRetrieved >= $maxItems) {
+   291     1x                      return new Success($allStores);
    292                         }
    293
+   294    16x                  $allStores->add($store);
+   295    16x                  ++$itemsRetrieved;
    296                     }
    297
+   298    20x              $continuationToken = $response->getContinuationToken();
    299
+   300    20x              if (null === $continuationToken || '' === $continuationToken) {
+   301    11x                  break;
    302                     }
    303
+   304    12x              if (null !== $maxItems && $itemsRetrieved >= $maxItems) {
+   305     2x                  break;
    306                     }
    307
+   308    11x              if ($tokens->repeated($continuationToken)) {
+   309     3x                  return new Failure(ContinuationTokens::repeatedTokenException());
    310                     }
    311
+   312    11x              if ($tokens->tooManyWithoutResults($response->getStores()->count())) {
+   313     4x                  return new Failure(ContinuationTokens::withoutResultsException());
    314                     }
    315                 }
    316
+   317    13x          return new Success($allStores);
    318             }
    319
    320             /**
    321              * @inheritDoc
    322              */
    323             #[Override]
    324             public function listStores(
    325                 ?string $continuationToken = null,
    326                 ?int $pageSize = null,
    327                 ?string $name = null,
    328             ): FailureInterface | SuccessInterface {
+   329   244x          $result = $this->storeRepository->list($continuationToken, $pageSize, $name);
    330
+   331   244x          return $result instanceof FailureInterface || $result instanceof SuccessInterface ? $result : new Failure(ClientError::Serialization->exception(context: ['message' => 'Unexpected result type']));
    332             }
    333         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
