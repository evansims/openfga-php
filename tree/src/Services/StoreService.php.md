[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `StoreService.php`

# `src/Services/StoreService.php`

**100.0%** of lines covered: 103 of 103.

[View on GitHub](https://github.com/evansims/openfga-php/blob/fab9cf94edd8760e45355f90fc00991942305e7b/src/Services/StoreService.php) at `fab9cf9`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-23 | no change | 100.0% | [#199 feat: item limits on listings; escape server text; correct examples](https://github.com/evansims/openfga-php/pull/199) |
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
     25         use function min;
     26         use function sprintf;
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
     46              * The most stores the API returns in one page.
     47              */
     48             private const int MAX_PAGE_SIZE = 100;
     49
     50             /**
     51              * Maximum allowed length for store names.
     52              */
     53             private const int MAX_STORE_NAME_LENGTH = 256;
     54
     55             /**
     56              * The error code the server sends with a 404 for a store that does not exist; any other 404,
     57              * such as one from a wrong base URL or a proxy, is not a missing store.
     58              */
     59             private const string STORE_NOT_FOUND_CODE = 'store_id_not_found';
     60
     61             /**
     62              * Create a new store service instance.
     63              *
     64              * @param StoreRepositoryInterface $storeRepository The repository for store operations
     65              */
     66             public function __construct(
     67                 private StoreRepositoryInterface $storeRepository,
     68             ) {
+    69   340x      }
     70
     71             /**
     72              * @inheritDoc
     73              *
     74              * @throws ClientThrowable          If validation or serialization errors occur
     75              * @throws InvalidArgumentException If message translation parameters are invalid
     76              * @throws ReflectionException      If exception location capture fails
     77              * @throws Throwable                If result unwrapping fails
     78              */
     79             #[Override]
     80             public function createStore(string $name): FailureInterface | SuccessInterface
     81             {
+    82    12x          $name = trim($name);
     83
     84                 // Validate store name
+    85    12x          if ('' === $name) {
+    86     1x              return new Failure(
+    87     1x                  ClientError::Validation->exception(
+    88     1x                      context: ['message' => Translator::trans(Messages::STORE_NAME_REQUIRED)],
+    89     1x                  ),
+    90     1x              );
     91                 }
     92
+    93    11x          if (self::MAX_STORE_NAME_LENGTH < mb_strlen($name)) {
+    94     1x              return new Failure(
+    95     1x                  ClientError::Validation->exception(
+    96     1x                      context: [
+    97     1x                          'message' => sprintf(
+    98     1x                              Translator::trans(Messages::STORE_NAME_TOO_LONG),
+    99     1x                              self::MAX_STORE_NAME_LENGTH,
+   100     1x                              mb_strlen($name),
+   101     1x                          ),
+   102     1x                      ],
+   103     1x                  ),
+   104     1x              );
    105                 }
    106
+   107    10x          $result = $this->storeRepository->create($name);
    108
+   109    10x          return $result instanceof FailureInterface || $result instanceof SuccessInterface ? $result : new Failure(ClientError::Serialization->exception(context: ['message' => 'Unexpected result type']));
    110             }
    111
    112             /**
    113              * @inheritDoc
    114              *
    115              * @throws ClientThrowable          If validation or serialization errors occur
    116              * @throws InvalidArgumentException If message translation parameters are invalid
    117              * @throws ReflectionException      If exception location capture fails
    118              * @throws Throwable                If result unwrapping fails
    119              */
    120             #[Override]
    121             public function deleteStore(string $storeId, bool $confirmExists = true): FailureInterface | SuccessInterface
    122             {
+   123     8x          if ($confirmExists) {
+   124     7x              $findResult = $this->findStore($storeId);
    125
+   126     7x              if ($findResult instanceof FailureInterface) {
+   127     6x                  return $findResult;
    128                     }
    129                 }
    130
+   131     2x          $result = $this->storeRepository->delete($storeId);
    132
+   133     2x          return $result instanceof FailureInterface || $result instanceof SuccessInterface ? $result : new Failure(ClientError::Serialization->exception(context: ['message' => 'Unexpected result type']));
    134             }
    135
    136             /**
    137              * @inheritDoc
    138              *
    139              * @throws ClientThrowable          If validation or serialization errors occur
    140              * @throws InvalidArgumentException If message translation parameters are invalid
    141              * @throws ReflectionException      If exception location capture fails
    142              * @throws Throwable                If result unwrapping fails
    143              */
    144             #[Override]
    145             public function findStore(string $storeId): FailureInterface | SuccessInterface
    146             {
+   147    34x          $result = $this->storeRepository->get($storeId);
    148
+   149    34x          $finalResult = $result instanceof FailureInterface || $result instanceof SuccessInterface ? $result : new Failure(ClientError::Serialization->exception(context: ['message' => 'Unexpected result type']));
    150
+   151    34x          $recoveredResult = $finalResult->recover(static function (Throwable $error) use ($storeId): Failure {
    152                     if (
+   153    32x                  ! $error instanceof NetworkException
+   154    32x                  || NetworkError::UndefinedEndpoint !== $error->kind()
+   155    32x                  || self::STORE_NOT_FOUND_CODE !== ($error->context()['code'] ?? null)
    156                     ) {
+   157    28x                  return new Failure($error);
    158                     }
    159
+   160     4x              return new Failure(
+   161     4x                  NetworkError::UndefinedEndpoint->exception(
+   162     4x                      request: $error->request(),
+   163     4x                      response: $error->response(),
+   164     4x                      context: [
+   165     4x                          ...$error->context(),
+   166     4x                          'message' => sprintf(Translator::trans(Messages::STORE_NOT_FOUND), $storeId),
+   167     4x                      ],
+   168     4x                      prev: $error,
+   169     4x                  ),
+   170     4x              );
+   171    34x          });
    172
+   173    34x          return $recoveredResult instanceof FailureInterface || $recoveredResult instanceof SuccessInterface ? $recoveredResult : new Failure(ClientError::Serialization->exception(context: ['message' => 'Unexpected result type']));
    174             }
    175
    176             /**
    177              * @inheritDoc
    178              *
    179              * @throws ClientThrowable          If validation or serialization errors occur
    180              * @throws InvalidArgumentException If message translation parameters are invalid
    181              * @throws ReflectionException      If exception location capture fails
    182              * @throws Throwable                If result unwrapping fails
    183              */
    184             #[Override]
    185             public function findStoresByName(string $pattern, ?int $maxItems = null): FailureInterface | SuccessInterface
    186             {
+   187     4x          $listResult = $this->listAllStores();
    188
+   189     4x          if ($listResult instanceof FailureInterface) {
+   190     1x              return $listResult;
    191                 }
    192
+   193     3x          $stores = $listResult->unwrap();
    194
+   195     3x          if (! $stores instanceof Stores) {
    196                     return new Failure(
    197                         ClientError::Serialization->exception(
    198                             context: ['message' => Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE)],
    199                         ),
    200                     );
    201                 }
    202
+   203     3x          $matchingStores = new Stores;
+   204     3x          $itemsFound = 0;
    205
+   206     3x          foreach ($stores as $store) {
    207                     // Use fnmatch for wildcard pattern matching
+   208     3x              if (fnmatch($pattern, $store->getName(), FNM_CASEFOLD)) {
+   209     3x                  if (null !== $maxItems && $itemsFound >= $maxItems) {
+   210     1x                      break;
    211                         }
    212
+   213     3x                  $matchingStores->add($store);
+   214     3x                  ++$itemsFound;
    215                     }
    216                 }
    217
+   218     3x          return new Success($matchingStores);
    219             }
    220
    221             /**
    222              * @inheritDoc
    223              *
    224              * @throws ClientThrowable          If validation or serialization errors occur
    225              * @throws InvalidArgumentException If message translation parameters are invalid
    226              * @throws ReflectionException      If exception location capture fails
    227              * @throws Throwable                If result unwrapping fails
    228              */
    229             #[Override]
    230             public function getOrCreateStore(string $name): FailureInterface | SuccessInterface
    231             {
+   232     3x          $name = trim($name);
    233
    234                 // First, try to find an existing store with this name
+   235     3x          $listResult = $this->listAllStores();
    236
+   237     3x          if ($listResult instanceof FailureInterface) {
+   238     1x              return $listResult;
    239                 }
    240
+   241     2x          $stores = $listResult->unwrap();
    242
+   243     2x          if (! $stores instanceof Stores) {
    244                     return new Failure(
    245                         ClientError::Serialization->exception(
    246                             context: ['message' => Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE)],
    247                         ),
    248                     );
    249                 }
    250
    251                 // Look for a store with the exact name
+   252     2x          foreach ($stores as $store) {
+   253     2x              if ($store->getName() === $name) {
+   254     1x                  return new Success($store);
    255                     }
    256                 }
    257
    258                 // No existing store found, create a new one
+   259     1x          return $this->createStore($name);
    260             }
    261
    262             /**
    263              * @inheritDoc
    264              *
    265              * @throws ClientThrowable          If validation or serialization errors occur
    266              * @throws InvalidArgumentException If message translation parameters are invalid
    267              * @throws ReflectionException      If exception location capture fails
    268              * @throws Throwable                If result unwrapping fails
    269              */
    270             #[Override]
    271             public function listAllStores(?int $maxItems = null): FailureInterface | SuccessInterface
    272             {
+   273    31x          $allStores = new Stores;
    274
+   275    31x          if (null !== $maxItems && 1 > $maxItems) {
+   276     2x              return new Success($allStores);
    277                 }
    278
+   279    29x          $continuationToken = null;
+   280    29x          $itemsRetrieved = 0;
+   281    29x          $tokens = new ContinuationTokens;
    282
+   283    29x          while (true) {
+   284    29x              $result = $this->storeRepository->list(
+   285    29x                  continuationToken: $continuationToken,
+   286    29x                  pageSize: null === $maxItems ? null : min(self::MAX_PAGE_SIZE, $maxItems - $itemsRetrieved),
+   287    29x              );
    288
+   289    29x              if ($result instanceof FailureInterface) {
    290                         return $result;
    291                     }
    292
+   293    29x              $response = $result->unwrap();
    294
+   295    29x              if (! $response instanceof ListStoresResponse) {
    296                         return new Failure(
    297                             ClientError::Serialization->exception(
    298                                 context: ['message' => Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE)],
    299                             ),
    300                         );
    301                     }
    302
+   303    29x              foreach ($response->getStores() as $store) {
+   304    24x                  if (null !== $maxItems && $itemsRetrieved >= $maxItems) {
+   305     3x                      return new Success($allStores);
    306                         }
    307
+   308    24x                  $allStores->add($store);
+   309    24x                  ++$itemsRetrieved;
    310                     }
    311
+   312    26x              $continuationToken = $response->getContinuationToken();
    313
+   314    26x              if (null === $continuationToken || '' === $continuationToken) {
+   315    13x                  break;
    316                     }
    317
+   318    18x              if (null !== $maxItems && $itemsRetrieved >= $maxItems) {
+   319     6x                  break;
    320                     }
    321
+   322    14x              if ($tokens->repeated($continuationToken)) {
+   323     3x                  return new Failure(ContinuationTokens::repeatedTokenException());
    324                     }
    325
+   326    14x              if ($tokens->tooManyWithoutResults($response->getStores()->count())) {
+   327     4x                  return new Failure(ContinuationTokens::withoutResultsException());
    328                     }
    329                 }
    330
+   331    19x          return new Success($allStores);
    332             }
    333
    334             /**
    335              * @inheritDoc
    336              */
    337             #[Override]
    338             public function listStores(
    339                 ?string $continuationToken = null,
    340                 ?int $pageSize = null,
    341                 ?string $name = null,
    342             ): FailureInterface | SuccessInterface {
+   343   265x          $result = $this->storeRepository->list($continuationToken, $pageSize, $name);
    344
+   345   265x          return $result instanceof FailureInterface || $result instanceof SuccessInterface ? $result : new Failure(ClientError::Serialization->exception(context: ['message' => 'Unexpected result type']));
    346             }
    347         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
