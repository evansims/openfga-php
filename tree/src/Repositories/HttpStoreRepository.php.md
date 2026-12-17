[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Repositories](README.md) / `HttpStoreRepository.php`

# `src/Repositories/HttpStoreRepository.php`

**100.0%** of lines covered: 67 of 67.

[View on GitHub](https://github.com/evansims/openfga-php/blob/3e3e6b4db0466c6a253835d5cd7c16b6f6e3e693/src/Repositories/HttpStoreRepository.php) at `3e3e6b4`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-16 | no change | 100.0% | [#159 feat: request parity with OpenFGA v1.23.1](https://github.com/evansims/openfga-php/pull/159) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Repositories;
      6
      7         use OpenFGA\Exceptions\ClientError;
      8         use OpenFGA\Messages;
      9         use OpenFGA\Models\Collections\{Stores};
     10         use OpenFGA\Models\{Store};
     11         use OpenFGA\Requests\{CreateStoreRequest, DeleteStoreRequest, GetStoreRequest, ListStoresRequest};
     12         use OpenFGA\Responses\{CreateStoreResponse, DeleteStoreResponse, GetStoreResponse, ListStoresResponse};
     13         use OpenFGA\Results\{Failure, ResultInterface, Success};
     14         use OpenFGA\Schemas\SchemaValidatorInterface;
     15         use OpenFGA\Services\HttpServiceInterface;
     16         use OpenFGA\Translation\Translator;
     17         use Override;
     18         use Psr\Http\Message\RequestInterface;
     19         use Throwable;
     20
     21         use function max;
     22         use function min;
     23         use function trim;
     24
     25         /**
     26          * HTTP implementation of the store repository.
     27          *
     28          * This repository provides a domain-focused abstraction for store operations,
     29          * handling all HTTP communication through the injected HttpService. It converts
     30          * domain objects to API requests, sends them via HTTP, and transforms responses
     31          * back to domain objects while maintaining proper error handling.
     32          *
     33          * The repository encapsulates all HTTP-specific concerns including request/response
     34          * transformation, pagination handling, and API error mapping. It follows the SDK's
     35          * Result pattern to provide safe error handling without exceptions for control flow.
     36          *
     37          * ## Implementation Details
     38          *
     39          * - Uses HttpService for all HTTP operations
     40          * - Validates responses using SchemaValidator
     41          * - Transforms API responses to domain objects
     42          * - Handles pagination for list operations
     43          * - Provides consistent error handling via Result pattern
     44          *
     45          * @see StoreRepositoryInterface For the domain contract
     46          * @see https://openfga.dev/docs/api#/Stores Store management documentation
     47          */
     48         final readonly class HttpStoreRepository implements StoreRepositoryInterface
     49         {
     50             private const int MAX_PAGE_SIZE = 100;
     51
     52             /**
     53              * @param HttpServiceInterface     $httpService Service for making HTTP requests
     54              * @param SchemaValidatorInterface $validator   Validator for API responses
     55              */
     56             public function __construct(
     57                 private HttpServiceInterface $httpService,
     58                 private SchemaValidatorInterface $validator,
     59             ) {
+    60   251x      }
     61
     62             /**
     63              * @inheritDoc
     64              */
     65             #[Override]
     66             public function create(string $name): ResultInterface
     67             {
     68                 try {
+    69    15x              $name = trim($name);
     70
+    71    15x              if ('' === $name) {
+    72     2x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_NAME_EMPTY)]);
     73                     }
     74
+    75    13x              $request = new CreateStoreRequest(name: $name);
     76
+    77    13x              $response = $this->httpService->send($request);
     78
+    79     7x              $lastRequest = $this->httpService->getLastRequest();
     80
+    81     7x              if (! $lastRequest instanceof RequestInterface) {
+    82     1x                  throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request']);
     83                     }
     84
+    85     6x              $createResponse = CreateStoreResponse::fromResponse(
+    86     6x                  $response,
+    87     6x                  $lastRequest,
+    88     6x                  $this->validator,
+    89     6x              );
     90
     91                     // Convert response to domain Store object
+    92     3x              $store = new Store(
+    93     3x                  id: $createResponse->getId(),
+    94     3x                  name: $createResponse->getName(),
+    95     3x                  createdAt: $createResponse->getCreatedAt(),
+    96     3x                  updatedAt: $createResponse->getUpdatedAt(),
+    97     3x              );
     98
+    99     3x              return new Success($store);
+   100    12x          } catch (Throwable $throwable) {
+   101    12x              return new Failure($throwable);
    102                 }
    103             }
    104
    105             /**
    106              * @inheritDoc
    107              */
    108             #[Override]
    109             public function delete(string $storeId): ResultInterface
    110             {
    111                 try {
+   112     6x              $request = new DeleteStoreRequest(store: $storeId);
    113
+   114     6x              $response = $this->httpService->send($request);
    115
+   116     4x              $lastRequest = $this->httpService->getLastRequest();
    117
+   118     4x              if (! $lastRequest instanceof RequestInterface) {
+   119     1x                  throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request']);
    120                     }
    121
+   122     3x              DeleteStoreResponse::fromResponse(
+   123     3x                  $response,
+   124     3x                  $lastRequest,
+   125     3x                  $this->validator,
+   126     3x              );
    127
    128                     // Return success with no data for delete operations
+   129     1x              return new Success(null);
+   130     5x          } catch (Throwable $throwable) {
+   131     5x              return new Failure($throwable);
    132                 }
    133             }
    134
    135             /**
    136              * @inheritDoc
    137              */
    138             #[Override]
    139             public function get(string $storeId): ResultInterface
    140             {
    141                 try {
+   142    24x              $request = new GetStoreRequest(store: $storeId);
    143
+   144    21x              $response = $this->httpService->send($request);
    145
+   146    14x              $lastRequest = $this->httpService->getLastRequest();
    147
+   148    14x              if (! $lastRequest instanceof RequestInterface) {
+   149     1x                  throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request']);
    150                     }
    151
+   152    13x              $getResponse = GetStoreResponse::fromResponse(
+   153    13x                  $response,
+   154    13x                  $lastRequest,
+   155    13x                  $this->validator,
+   156    13x              );
    157
    158                     // Return the full response object which contains the store data
+   159     1x              return new Success($getResponse);
+   160    23x          } catch (Throwable $throwable) {
+   161    23x              return new Failure($throwable);
    162                 }
    163             }
    164
    165             /**
    166              * @inheritDoc
    167              */
    168             #[Override]
    169             public function list(
    170                 ?string $continuationToken = null,
    171                 ?int $pageSize = null,
    172                 ?string $name = null,
    173             ): ResultInterface {
    174                 try {
    175                     // Normalize page size within allowed bounds
+   176   210x              $pageSize = null !== $pageSize ? max(1, min($pageSize, self::MAX_PAGE_SIZE)) : null;
    177
+   178   210x              $request = new ListStoresRequest(
+   179   210x                  continuationToken: $continuationToken,
+   180   210x                  pageSize: $pageSize,
+   181   210x                  name: $name,
+   182   210x              );
    183
+   184   210x              $response = $this->httpService->send($request);
    185
+   186   102x              $lastRequest = $this->httpService->getLastRequest();
    187
+   188   102x              if (! $lastRequest instanceof RequestInterface) {
+   189     1x                  throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request']);
    190                     }
    191
+   192   101x              $listResponse = ListStoresResponse::fromResponse(
+   193   101x                  $response,
+   194   101x                  $lastRequest,
+   195   101x                  $this->validator,
+   196   101x              );
    197
    198                     // Return the full response object which includes the stores collection and continuation token
+   199    87x              return new Success($listResponse);
+   200   128x          } catch (Throwable $throwable) {
+   201   128x              return new Failure($throwable);
    202                 }
    203             }
    204         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
