[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `StoreService.php`

# `src/Services/StoreService.php`

**100.0%** of lines covered: 92 of 92.

[View on GitHub](https://github.com/evansims/openfga-php/blob/6b05b0c9bc98adc36c0397a55ae741ee5c1a706e/src/Services/StoreService.php) at `6b05b0c`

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
      7         use const FNM_CASEFOLD;
      8
      9         use InvalidArgumentException;
     10         use OpenFGA\Exceptions\{ClientError, ClientThrowable, NetworkError};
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
     26         use function str_contains;
     27         use function trim;
     28
     29         /**
     30          * Service implementation for high-level store operations.
     31          *
     32          * This service provides business-focused abstractions over the StoreRepository,
     33          * adding validation, convenience methods, and enhanced error messages. It handles
     34          * common store management patterns while maintaining consistency with the SDK's
     35          * Result pattern for error handling.
     36          *
     37          * The service is designed to simplify store operations for application developers
     38          * by providing intuitive methods that handle edge cases and provide clear feedback.
     39          *
     40          * @see StoreServiceInterface For the complete API specification
     41          * @see https://openfga.dev/docs/api#/Stores Store management documentation
     42          */
     43         final readonly class StoreService implements StoreServiceInterface
     44         {
     45             /**
     46              * Maximum allowed length for store names.
     47              */
     48             private const int MAX_STORE_NAME_LENGTH = 256;
     49
     50             /**
     51              * Create a new store service instance.
     52              *
     53              * @param StoreRepositoryInterface $storeRepository The repository for store operations
     54              */
     55             public function __construct(
     56                 private StoreRepositoryInterface $storeRepository,
     57             ) {
+    58   216x      }
     59
     60             /**
     61              * @inheritDoc
     62              *
     63              * @throws ClientThrowable          If validation or serialization errors occur
     64              * @throws InvalidArgumentException If message translation parameters are invalid
     65              * @throws ReflectionException      If exception location capture fails
     66              * @throws Throwable                If result unwrapping fails
     67              */
     68             #[Override]
     69             public function createStore(string $name): FailureInterface | SuccessInterface
     70             {
+    71    10x          $name = trim($name);
     72
     73                 // Validate store name
+    74    10x          if ('' === $name) {
+    75     1x              return new Failure(
+    76     1x                  ClientError::Validation->exception(
+    77     1x                      context: ['message' => Translator::trans(Messages::STORE_NAME_REQUIRED)],
+    78     1x                  ),
+    79     1x              );
     80                 }
     81
+    82     9x          if (self::MAX_STORE_NAME_LENGTH < mb_strlen($name)) {
+    83     1x              return new Failure(
+    84     1x                  ClientError::Validation->exception(
+    85     1x                      context: [
+    86     1x                          'message' => sprintf(
+    87     1x                              Translator::trans(Messages::STORE_NAME_TOO_LONG),
+    88     1x                              self::MAX_STORE_NAME_LENGTH,
+    89     1x                              mb_strlen($name),
+    90     1x                          ),
+    91     1x                      ],
+    92     1x                  ),
+    93     1x              );
     94                 }
     95
+    96     8x          $result = $this->storeRepository->create($name);
     97
+    98     8x          return $result instanceof FailureInterface || $result instanceof SuccessInterface ? $result : new Failure(ClientError::Serialization->exception(context: ['message' => 'Unexpected result type']));
     99             }
    100
    101             /**
    102              * @inheritDoc
    103              *
    104              * @throws ClientThrowable          If validation or serialization errors occur
    105              * @throws InvalidArgumentException If message translation parameters are invalid
    106              * @throws ReflectionException      If exception location capture fails
    107              * @throws Throwable                If result unwrapping fails
    108              */
    109             #[Override]
    110             public function deleteStore(string $storeId, bool $confirmExists = true): FailureInterface | SuccessInterface
    111             {
+   112     6x          if ($confirmExists) {
+   113     5x              $findResult = $this->findStore($storeId);
    114
+   115     5x              if ($findResult instanceof FailureInterface) {
+   116     4x                  return $findResult;
    117                     }
    118                 }
    119
+   120     2x          $result = $this->storeRepository->delete($storeId);
    121
+   122     2x          return $result instanceof FailureInterface || $result instanceof SuccessInterface ? $result : new Failure(ClientError::Serialization->exception(context: ['message' => 'Unexpected result type']));
    123             }
    124
    125             /**
    126              * @inheritDoc
    127              *
    128              * @throws ClientThrowable          If validation or serialization errors occur
    129              * @throws InvalidArgumentException If message translation parameters are invalid
    130              * @throws ReflectionException      If exception location capture fails
    131              * @throws Throwable                If result unwrapping fails
    132              */
    133             #[Override]
    134             public function findStore(string $storeId): FailureInterface | SuccessInterface
    135             {
+   136    22x          $result = $this->storeRepository->get($storeId);
    137
+   138    22x          $finalResult = $result instanceof FailureInterface || $result instanceof SuccessInterface ? $result : new Failure(ClientError::Serialization->exception(context: ['message' => 'Unexpected result type']));
    139
+   140    22x          $recoveredResult = $finalResult->recover(static function (Throwable $error): Failure {
    141                     // Enhance error messages for common cases
+   142    20x              $message = $error->getMessage();
    143
+   144    20x              if (str_contains($message, '404') || str_contains($message, 'not found')) {
+   145     2x                  return new Failure(
+   146     2x                      NetworkError::UndefinedEndpoint->exception(
+   147     2x                          context: [
+   148     2x                              'message' => sprintf(
+   149     2x                                  Translator::trans(Messages::STORE_NOT_FOUND),
+   150     2x                                  'with the specified ID',
+   151     2x                              ),
+   152     2x                          ],
+   153     2x                      ),
+   154     2x                  );
    155                     }
    156
+   157    18x              return new Failure($error);
+   158    22x          });
    159
+   160    22x          return $recoveredResult instanceof FailureInterface || $recoveredResult instanceof SuccessInterface ? $recoveredResult : new Failure(ClientError::Serialization->exception(context: ['message' => 'Unexpected result type']));
    161             }
    162
    163             /**
    164              * @inheritDoc
    165              *
    166              * @throws ClientThrowable          If validation or serialization errors occur
    167              * @throws InvalidArgumentException If message translation parameters are invalid
    168              * @throws ReflectionException      If exception location capture fails
    169              * @throws Throwable                If result unwrapping fails
    170              */
    171             #[Override]
    172             public function findStoresByName(string $pattern, ?int $maxItems = null): FailureInterface | SuccessInterface
    173             {
+   174     3x          $listResult = $this->listAllStores();
    175
+   176     3x          if ($listResult instanceof FailureInterface) {
    177                     return $listResult;
    178                 }
    179
+   180     3x          $stores = $listResult->unwrap();
    181
+   182     3x          if (! $stores instanceof Stores) {
    183                     return new Failure(
    184                         ClientError::Serialization->exception(
    185                             context: ['message' => Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE)],
    186                         ),
    187                     );
    188                 }
    189
+   190     3x          $matchingStores = new Stores;
+   191     3x          $itemsFound = 0;
    192
+   193     3x          foreach ($stores as $store) {
    194                     // Use fnmatch for wildcard pattern matching
+   195     3x              if (fnmatch($pattern, $store->getName(), FNM_CASEFOLD)) {
+   196     3x                  if (null !== $maxItems && $itemsFound >= $maxItems) {
+   197     1x                      break;
    198                         }
    199
+   200     3x                  $matchingStores->add($store);
+   201     3x                  ++$itemsFound;
    202                     }
    203                 }
    204
+   205     3x          return new Success($matchingStores);
    206             }
    207
    208             /**
    209              * @inheritDoc
    210              *
    211              * @throws ClientThrowable          If validation or serialization errors occur
    212              * @throws InvalidArgumentException If message translation parameters are invalid
    213              * @throws ReflectionException      If exception location capture fails
    214              * @throws Throwable                If result unwrapping fails
    215              */
    216             #[Override]
    217             public function getOrCreateStore(string $name): FailureInterface | SuccessInterface
    218             {
+   219     2x          $name = trim($name);
    220
    221                 // First, try to find an existing store with this name
+   222     2x          $listResult = $this->listAllStores();
    223
+   224     2x          if ($listResult instanceof FailureInterface) {
    225                     return $listResult;
    226                 }
    227
+   228     2x          $stores = $listResult->unwrap();
    229
+   230     2x          if (! $stores instanceof Stores) {
    231                     return new Failure(
    232                         ClientError::Serialization->exception(
    233                             context: ['message' => Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE)],
    234                         ),
    235                     );
    236                 }
    237
    238                 // Look for a store with the exact name
+   239     2x          foreach ($stores as $store) {
+   240     2x              if ($store->getName() === $name) {
+   241     1x                  return new Success($store);
    242                     }
    243                 }
    244
    245                 // No existing store found, create a new one
+   246     1x          return $this->createStore($name);
    247             }
    248
    249             /**
    250              * @inheritDoc
    251              *
    252              * @throws ClientThrowable          If validation or serialization errors occur
    253              * @throws InvalidArgumentException If message translation parameters are invalid
    254              * @throws ReflectionException      If exception location capture fails
    255              * @throws Throwable                If result unwrapping fails
    256              */
    257             #[Override]
    258             public function listAllStores(?int $maxItems = null): FailureInterface | SuccessInterface
    259             {
+   260    16x          $allStores = new Stores;
+   261    16x          $continuationToken = null;
+   262    16x          $itemsRetrieved = 0;
+   263    16x          $tokens = new ContinuationTokens;
    264
+   265    16x          while (true) {
+   266    16x              $result = $this->storeRepository->list($continuationToken);
    267
+   268    16x              if ($result instanceof FailureInterface) {
    269                         return $result;
    270                     }
    271
+   272    16x              $response = $result->unwrap();
    273
+   274    16x              if (! $response instanceof ListStoresResponse) {
    275                         return new Failure(
    276                             ClientError::Serialization->exception(
    277                                 context: ['message' => Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE)],
    278                             ),
    279                         );
    280                     }
    281
+   282    16x              foreach ($response->getStores() as $store) {
+   283    15x                  if (null !== $maxItems && $itemsRetrieved >= $maxItems) {
+   284     1x                      return new Success($allStores);
    285                         }
    286
+   287    15x                  $allStores->add($store);
+   288    15x                  ++$itemsRetrieved;
    289                     }
    290
+   291    15x              $continuationToken = $response->getContinuationToken();
    292
+   293    15x              if (null === $continuationToken || '' === $continuationToken) {
+   294    10x                  break;
    295                     }
    296
+   297     7x              if (null !== $maxItems && $itemsRetrieved >= $maxItems) {
+   298     2x                  break;
    299                     }
    300
+   301     6x              if ($tokens->repeated($continuationToken)) {
+   302     3x                  return new Failure(ContinuationTokens::repeatedTokenException());
    303                     }
    304                 }
    305
+   306    12x          return new Success($allStores);
    307             }
    308
    309             /**
    310              * @inheritDoc
    311              */
    312             #[Override]
    313             public function listStores(
    314                 ?string $continuationToken = null,
    315                 ?int $pageSize = null,
    316                 ?string $name = null,
    317             ): FailureInterface | SuccessInterface {
+   318   170x          $result = $this->storeRepository->list($continuationToken, $pageSize, $name);
    319
+   320   170x          return $result instanceof FailureInterface || $result instanceof SuccessInterface ? $result : new Failure(ClientError::Serialization->exception(context: ['message' => 'Unexpected result type']));
    321             }
    322         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
