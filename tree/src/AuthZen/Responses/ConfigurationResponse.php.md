[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [AuthZen](../README.md) / [Responses](README.md) / `ConfigurationResponse.php`

# `src/AuthZen/Responses/ConfigurationResponse.php`

**100.0%** of lines covered: 36 of 36.

[View on GitHub](https://github.com/evansims/openfga-php/blob/6b05b0c9bc98adc36c0397a55ae741ee5c1a706e/src/AuthZen/Responses/ConfigurationResponse.php) at `6b05b0c`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-17 | added | 100.0% | [#162 feat: add an experimental AuthZEN client](https://github.com/evansims/openfga-php/pull/162) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\AuthZen\Responses;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\Exceptions\{NetworkException, SerializationException};
      9         use OpenFGA\Network\RequestManager;
     10         use OpenFGA\Responses\Response;
     11         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty, SchemaValidatorInterface};
     12         use Override;
     13         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     14         use ReflectionException;
     15
     16         /**
     17          * A store's AuthZEN configuration, decoded from the server's response.
     18          *
     19          * @experimental Experimental in OpenFGA; may change in a minor release.
     20          *
     21          * @see ConfigurationResponseInterface
     22          * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
     23          */
     24         final class ConfigurationResponse extends Response implements ConfigurationResponseInterface
     25         {
     26             private static ?SchemaInterface $schema = null;
     27
     28             /**
     29              * @param string       $policyDecisionPoint       The PDP identifier, an HTTPS URL
     30              * @param string       $accessEvaluationEndpoint  The URL of the access evaluation endpoint
     31              * @param string|null  $accessEvaluationsEndpoint The URL of the batch evaluations endpoint, or null for none
     32              * @param string|null  $searchSubjectEndpoint     The URL of the subject search endpoint, or null for none
     33              * @param string|null  $searchResourceEndpoint    The URL of the resource search endpoint, or null for none
     34              * @param string|null  $searchActionEndpoint      The URL of the action search endpoint, or null for none
     35              * @param list<string> $capabilities              The capabilities the server supports, as URNs
     36              * @param string|null  $signedMetadata            The signed metadata JWT, or null for none
     37              *
     38              * @experimental Experimental in OpenFGA; may change in a minor release.
     39              */
     40             public function __construct(
     41                 private readonly string $policyDecisionPoint,
     42                 private readonly string $accessEvaluationEndpoint,
     43                 private readonly ?string $accessEvaluationsEndpoint = null,
     44                 private readonly ?string $searchSubjectEndpoint = null,
     45                 private readonly ?string $searchResourceEndpoint = null,
     46                 private readonly ?string $searchActionEndpoint = null,
     47                 private readonly array $capabilities = [],
     48                 private readonly ?string $signedMetadata = null,
     49             ) {
+    50     7x      }
     51
     52             /**
     53              * @inheritDoc
     54              *
     55              * @throws InvalidArgumentException If message translation parameters are invalid
     56              * @throws NetworkException         If the API returns an error response, such as 404 when AuthZEN is not enabled
     57              * @throws ReflectionException      If exception location capture fails
     58              * @throws SerializationException   If JSON parsing or schema validation fails
     59              *
     60              * @experimental Experimental in OpenFGA; may change in a minor release.
     61              */
     62             #[Override]
     63             public static function fromResponse(
     64                 HttpResponseInterface $response,
     65                 HttpRequestInterface $request,
     66                 SchemaValidatorInterface $validator,
     67             ): ConfigurationResponseInterface {
+    68    10x          if (200 === $response->getStatusCode()) {
+    69     8x              $data = self::parseResponse($response, $request);
     70
+    71     8x              $validator->registerSchema(self::schema());
     72
+    73     8x              return $validator->validateAndTransform($data, self::class);
     74                 }
     75
+    76     2x          RequestManager::handleResponseException(
+    77     2x              response: $response,
+    78     2x              request: $request,
+    79     2x          );
     80             }
     81
     82             /**
     83              * @inheritDoc
     84              *
     85              * @experimental Experimental in OpenFGA; may change in a minor release.
     86              */
     87             #[Override]
     88             public static function schema(): SchemaInterface
     89             {
+    90     8x          return self::$schema ??= new Schema(
+    91     8x              className: self::class,
+    92     8x              properties: [
+    93     8x                  new SchemaProperty(name: 'policy_decision_point', type: 'string', required: true),
+    94     8x                  new SchemaProperty(name: 'access_evaluation_endpoint', type: 'string', required: true),
+    95     8x                  new SchemaProperty(name: 'access_evaluations_endpoint', type: 'string', required: false),
+    96     8x                  new SchemaProperty(name: 'search_subject_endpoint', type: 'string', required: false),
+    97     8x                  new SchemaProperty(name: 'search_resource_endpoint', type: 'string', required: false),
+    98     8x                  new SchemaProperty(name: 'search_action_endpoint', type: 'string', required: false),
+    99     8x                  new SchemaProperty(
+   100     8x                      name: 'capabilities',
+   101     8x                      type: 'array',
+   102     8x                      items: ['type' => 'string'],
+   103     8x                      required: false,
+   104     8x                      default: [],
+   105     8x                  ),
+   106     8x                  new SchemaProperty(name: 'signed_metadata', type: 'string', required: false),
+   107     8x              ],
+   108     8x          );
    109             }
    110
    111             /**
    112              * @inheritDoc
    113              *
    114              * @experimental Experimental in OpenFGA; may change in a minor release.
    115              */
    116             #[Override]
    117             public function getAccessEvaluationEndpoint(): string
    118             {
+   119     2x          return $this->accessEvaluationEndpoint;
    120             }
    121
    122             /**
    123              * @inheritDoc
    124              *
    125              * @experimental Experimental in OpenFGA; may change in a minor release.
    126              */
    127             #[Override]
    128             public function getAccessEvaluationsEndpoint(): ?string
    129             {
+   130     2x          return $this->accessEvaluationsEndpoint;
    131             }
    132
    133             /**
    134              * @inheritDoc
    135              *
    136              * @experimental Experimental in OpenFGA; may change in a minor release.
    137              */
    138             #[Override]
    139             public function getCapabilities(): array
    140             {
+   141     2x          return $this->capabilities;
    142             }
    143
    144             /**
    145              * @inheritDoc
    146              *
    147              * @experimental Experimental in OpenFGA; may change in a minor release.
    148              */
    149             #[Override]
    150             public function getPolicyDecisionPoint(): string
    151             {
+   152     3x          return $this->policyDecisionPoint;
    153             }
    154
    155             /**
    156              * @inheritDoc
    157              *
    158              * @experimental Experimental in OpenFGA; may change in a minor release.
    159              */
    160             #[Override]
    161             public function getSearchActionEndpoint(): ?string
    162             {
+   163     2x          return $this->searchActionEndpoint;
    164             }
    165
    166             /**
    167              * @inheritDoc
    168              *
    169              * @experimental Experimental in OpenFGA; may change in a minor release.
    170              */
    171             #[Override]
    172             public function getSearchResourceEndpoint(): ?string
    173             {
+   174     2x          return $this->searchResourceEndpoint;
    175             }
    176
    177             /**
    178              * @inheritDoc
    179              *
    180              * @experimental Experimental in OpenFGA; may change in a minor release.
    181              */
    182             #[Override]
    183             public function getSearchSubjectEndpoint(): ?string
    184             {
+   185     2x          return $this->searchSubjectEndpoint;
    186             }
    187
    188             /**
    189              * @inheritDoc
    190              *
    191              * @experimental Experimental in OpenFGA; may change in a minor release.
    192              */
    193             #[Override]
    194             public function getSignedMetadata(): ?string
    195             {
+   196     2x          return $this->signedMetadata;
    197             }
    198         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
