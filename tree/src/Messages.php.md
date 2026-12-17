[evansims/openfga-php](../../README.md) / [src](README.md) / `Messages.php`

# `src/Messages.php`

**100.0%** of lines covered: 115 of 115.

[View on GitHub](https://github.com/evansims/openfga-php/blob/9d3477502c4c570a6fea888ea652f0999e93df90/src/Messages.php) at `9d34775`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-16 | no change | 100.0% | [#160 fix: retry refused responses, honor Retry-After and bound result-less streams](https://github.com/evansims/openfga-php/pull/160) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA;
      6
      7         /**
      8          * Centralized message keys for all exception messages in the OpenFGA PHP SDK.
      9          *
     10          * This enum provides type-safe access to all translatable message keys used
     11          * throughout the library for exceptions, error messages, and user-facing text.
     12          * Messages are organized by category and support parameter substitution for
     13          * dynamic content through the translation system.
     14          *
     15          * All message keys map to translations in the translation files located in
     16          * the translations/ directory, supporting multiple locales for internationalization.
     17          *
     18          * @see Translation\TranslatorInterface For the translation system
     19          */
     20         enum Messages: string
     21         {
     22             // Assertion validation messages
     23             case ASSERTIONS_EMPTY_COLLECTION = 'assertions.empty_collection';
     24
     25             case ASSERTIONS_INVALID_TUPLE_KEY = 'assertions.invalid_tuple_key';
     26
     27             case ASSERTIONS_NONE_STORED = 'assertions.none_stored';
     28
     29             case ASSERTIONS_RESULT_MISSING = 'assertions.result_missing';
     30
     31             case AUTH_ACCESS_TOKEN_MUST_BE_STRING = 'auth.access_token_must_be_string';
     32
     33             // AuthenticationError defaults
     34             case AUTH_ERROR_TOKEN_EXPIRED = 'exception.auth.token_expired';
     35
     36             case AUTH_ERROR_TOKEN_INVALID = 'exception.auth.token_invalid';
     37
     38             case AUTH_ERROR_TOKEN_REQUEST_FAILED = 'exception.auth.token_request_failed';
     39
     40             case AUTH_EXPIRES_IN_MUST_BE_INTEGER = 'auth.expires_in_must_be_integer';
     41
     42             // Authentication messages
     43             case AUTH_INVALID_RESPONSE_FORMAT = 'auth.invalid_response_format';
     44
     45             case AUTH_MISSING_REQUIRED_FIELDS = 'auth.missing_required_fields';
     46
     47             // User-friendly authentication messages
     48             case AUTH_USER_MESSAGE_TOKEN_EXPIRED = 'auth.user_message.token_expired';
     49
     50             case AUTH_USER_MESSAGE_TOKEN_INVALID = 'auth.user_message.token_invalid';
     51
     52             case AUTH_USER_MESSAGE_TOKEN_REQUEST_FAILED = 'auth.user_message.token_request_failed';
     53
     54             case BATCH_TUPLE_CHUNK_SIZE_EXCEEDED = 'validation.batch_tuple_chunk_size_exceeded';
     55
     56             // Batch tuple operation validation messages
     57             case BATCH_TUPLE_CHUNK_SIZE_POSITIVE = 'validation.batch_tuple_chunk_size_positive';
     58
     59             // Default Exception Messages for Error Enums
     60             // ClientError defaults
     61             case CLIENT_ERROR_AUTHENTICATION = 'exception.client.authentication';
     62
     63             case CLIENT_ERROR_CONFIGURATION = 'exception.client.configuration';
     64
     65             case CLIENT_ERROR_NETWORK = 'exception.client.network';
     66
     67             case CLIENT_ERROR_SERIALIZATION = 'exception.client.serialization';
     68
     69             case CLIENT_ERROR_VALIDATION = 'exception.client.validation';
     70
     71             case CLIENT_URL_REQUIRED = 'client.url_required';
     72
     73             case COLLECTION_INVALID_ITEM_INSTANCE = 'collection.invalid_item_instance';
     74
     75             case COLLECTION_INVALID_ITEM_TYPE_INTERFACE = 'collection.invalid_item_type_interface';
     76
     77             case COLLECTION_INVALID_KEY_TYPE = 'collection.invalid_key_type';
     78
     79             case COLLECTION_INVALID_POSITION = 'collection.invalid_position';
     80
     81             case COLLECTION_INVALID_VALUE_TYPE = 'collection.invalid_value_type';
     82
     83             case COLLECTION_KEY_MUST_BE_STRING = 'collection.key_must_be_string';
     84
     85             // Collection type validation messages
     86             case COLLECTION_UNDEFINED_ITEM_TYPE = 'collection.undefined_item_type';
     87
     88             // ConfigurationError defaults
     89             case CONFIG_ERROR_HTTP_CLIENT_MISSING = 'exception.config.http_client_missing';
     90
     91             case CONFIG_ERROR_HTTP_REQUEST_FACTORY_MISSING = 'exception.config.http_request_factory_missing';
     92
     93             case CONFIG_ERROR_HTTP_RESPONSE_FACTORY_MISSING = 'exception.config.http_response_factory_missing';
     94
     95             case CONFIG_ERROR_HTTP_STREAM_FACTORY_MISSING = 'exception.config.http_stream_factory_missing';
     96
     97             case CONFIG_ERROR_INVALID_LANGUAGE = 'exception.config.invalid_language';
     98
     99             case CONFIG_ERROR_INVALID_RETRY_COUNT = 'exception.config.invalid_retry_count';
    100
    101             case CONFIG_ERROR_INVALID_URL = 'exception.config.invalid_url';
    102
    103             // Consistency enum descriptions
    104             case CONSISTENCY_HIGHER_CONSISTENCY_DESCRIPTION = 'consistency.higher_consistency.description';
    105
    106             case CONSISTENCY_MINIMIZE_LATENCY_DESCRIPTION = 'consistency.minimize_latency.description';
    107
    108             case CONSISTENCY_UNSPECIFIED_DESCRIPTION = 'consistency.unspecified.description';
    109
    110             case DSL_DUPLICATE_CONDITION = 'dsl.duplicate_condition';
    111
    112             case DSL_DUPLICATE_CONDITION_PARAMETER = 'dsl.duplicate_condition_parameter';
    113
    114             case DSL_DUPLICATE_RELATION = 'dsl.duplicate_relation';
    115
    116             case DSL_DUPLICATE_TYPE = 'dsl.duplicate_type';
    117
    118             case DSL_INPUT_EMPTY = 'dsl.input_empty';
    119
    120             case DSL_INPUT_TOO_LARGE = 'dsl.input_too_large';
    121
    122             case DSL_INVALID_COMPUTED_USERSET = 'dsl.invalid_computed_userset';
    123
    124             case DSL_INVALID_COMPUTED_USERSET_RELATION = 'dsl.invalid_computed_userset_relation';
    125
    126             case DSL_INVALID_CONDITION = 'dsl.invalid_condition';
    127
    128             case DSL_INVALID_CONDITION_PARAMETER = 'dsl.invalid_condition_parameter';
    129
    130             case DSL_NESTING_TOO_DEEP = 'dsl.nesting_too_deep';
    131
    132             // DSL Transformer messages
    133             case DSL_PARSE_FAILED = 'dsl.parse_failed';
    134
    135             case DSL_PATTERN_EMPTY = 'dsl.pattern_empty';
    136
    137             case DSL_UNBALANCED_PARENTHESES_CLOSING = 'dsl.unbalanced_parentheses_closing';
    138
    139             case DSL_UNBALANCED_PARENTHESES_OPENING = 'dsl.unbalanced_parentheses_opening';
    140
    141             case DSL_UNRECOGNIZED_LINE = 'dsl.unrecognized_line';
    142
    143             case DSL_UNRECOGNIZED_TERM = 'dsl.unrecognized_term';
    144
    145             case HELPER_CLIENT_MISSING = 'client.helper_client_missing';
    146
    147             // Batch check validation messages
    148             case INVALID_BATCH_CHECK_EMPTY = 'validation.batch_check_empty';
    149
    150             case INVALID_CORRELATION_ID = 'validation.invalid_correlation_id';
    151
    152             case INVALID_CORRELATION_ID_DUPLICATE = 'validation.duplicate_correlation_id';
    153
    154             case JWT_INVALID_AUDIENCE = 'auth.jwt.invalid_audience';
    155
    156             // JWT validation messages
    157             case JWT_INVALID_FORMAT = 'auth.jwt.invalid_format';
    158
    159             case JWT_INVALID_HEADER = 'auth.jwt.invalid_header';
    160
    161             case JWT_INVALID_ISSUER = 'auth.jwt.invalid_issuer';
    162
    163             case JWT_INVALID_PAYLOAD = 'auth.jwt.invalid_payload';
    164
    165             case JWT_MISSING_REQUIRED_CLAIMS = 'auth.jwt.missing_required_claims';
    166
    167             case JWT_TOKEN_EXPIRED = 'auth.jwt.token_expired';
    168
    169             case JWT_TOKEN_NOT_YET_VALID = 'auth.jwt.token_not_yet_valid';
    170
    171             case MODEL_CONDITION_PARAMETER_NAME_REQUIRED = 'model.condition_parameter_name_required';
    172
    173             case MODEL_DUPLICATE_CONDITION = 'model.duplicate_condition';
    174
    175             case MODEL_DUPLICATE_TYPE = 'model.duplicate_type';
    176
    177             case MODEL_INVALID_IDENTIFIER_FORMAT = 'model.invalid_identifier_format';
    178
    179             // Model validation messages
    180             case MODEL_INVALID_TUPLE_KEY = 'model.invalid_tuple_key';
    181
    182             case MODEL_LEAF_MISSING_CONTENT = 'model.leaf_missing_content';
    183
    184             case MODEL_NO_MODELS_IN_STORE = 'model.no_models_in_store';
    185
    186             case MODEL_SOURCE_INFO_FILE_EMPTY = 'model.source_info_file_empty';
    187
    188             case MODEL_STORE_MISMATCH = 'model.store_mismatch';
    189
    190             case MODEL_TYPE_DEFINITIONS_EMPTY = 'model.type_definitions_empty';
    191
    192             case MODEL_TYPED_WILDCARD_TYPE_EMPTY = 'model.typed_wildcard_type_empty';
    193
    194             // Network messages
    195             case NETWORK_CONTINUATION_TOKEN_REPEATED = 'network.continuation_token_repeated';
    196
    197             case NETWORK_ERROR = 'network.error';
    198
    199             // NetworkError defaults
    200             case NETWORK_ERROR_CONFLICT = 'exception.network.conflict';
    201
    202             case NETWORK_ERROR_FORBIDDEN = 'exception.network.forbidden';
    203
    204             case NETWORK_ERROR_INVALID = 'exception.network.invalid';
    205
    206             case NETWORK_ERROR_REQUEST = 'exception.network.request';
    207
    208             case NETWORK_ERROR_SERVER = 'exception.network.server';
    209
    210             case NETWORK_ERROR_TIMEOUT = 'exception.network.timeout';
    211
    212             case NETWORK_ERROR_UNAUTHENTICATED = 'exception.network.unauthenticated';
    213
    214             case NETWORK_ERROR_UNDEFINED_ENDPOINT = 'exception.network.undefined_endpoint';
    215
    216             case NETWORK_ERROR_UNEXPECTED = 'exception.network.unexpected';
    217
    218             case NETWORK_RESPONSE_TOO_LARGE = 'network.response_too_large';
    219
    220             case NETWORK_STREAM_LINE_TOO_LARGE = 'network.stream_line_too_large';
    221
    222             case NETWORK_STREAM_NO_RESULTS = 'network.stream_no_results';
    223
    224             case NETWORK_STREAM_STALLED = 'network.stream_stalled';
    225
    226             case NETWORK_UNEXPECTED_STATUS = 'network.unexpected_status';
    227
    228             // Client validation messages
    229             case NO_LAST_REQUEST_FOUND = 'client.no_last_request_found';
    230
    231             case REQUEST_AUTHZEN_PAGE_LIMIT_INVALID = 'request.authzen_page_limit_invalid';
    232
    233             case REQUEST_CONTINUATION_TOKEN_EMPTY = 'request.continuation_token_empty';
    234
    235             case REQUEST_MODEL_ID_EMPTY = 'request.model_id_empty';
    236
    237             case REQUEST_MODEL_ID_INVALID = 'request.model_id_invalid';
    238
    239             case REQUEST_OBJECT_EMPTY = 'request.object_empty';
    240
    241             case REQUEST_OBJECT_TYPE_EMPTY = 'request.object_type_empty';
    242
    243             case REQUEST_PAGE_SIZE_INVALID = 'request.page_size_invalid';
    244
    245             case REQUEST_RELATION_EMPTY = 'request.relation_empty';
    246
    247             // Request validation messages
    248             case REQUEST_STORE_ID_EMPTY = 'request.store_id_empty';
    249
    250             case REQUEST_STORE_ID_INVALID = 'request.store_id_invalid';
    251
    252             case REQUEST_STORE_NAME_EMPTY = 'request.store_name_empty';
    253
    254             case REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED = 'request.transactional_limit_exceeded';
    255
    256             case REQUEST_TYPE_EMPTY = 'request.type_empty';
    257
    258             case REQUEST_USER_EMPTY = 'request.user_empty';
    259
    260             case RESPONSE_UNEXPECTED_TYPE = 'response.unexpected_type';
    261
    262             case RESULT_FAILURE_NO_VALUE = 'result.failure_no_value';
    263
    264             // Result pattern messages
    265             case RESULT_SUCCESS_NO_ERROR = 'result.success_no_error';
    266
    267             // Schema validation messages
    268             case SCHEMA_CLASS_NOT_FOUND = 'schema.class_not_found';
    269
    270             case SCHEMA_ITEM_TYPE_NOT_FOUND = 'schema.item_type_not_found';
    271
    272             // SerializationError defaults
    273             case SERIALIZATION_ERROR_COULD_NOT_ADD_ITEMS = 'exception.serialization.could_not_add_items_to_collection';
    274
    275             case SERIALIZATION_ERROR_EMPTY_COLLECTION = 'exception.serialization.empty_collection';
    276
    277             case SERIALIZATION_ERROR_INVALID_ITEM_TYPE = 'exception.serialization.invalid_item_type';
    278
    279             case SERIALIZATION_ERROR_MISSING_REQUIRED_PARAM = 'exception.serialization.missing_required_constructor_parameter';
    280
    281             case SERIALIZATION_ERROR_RESPONSE = 'exception.serialization.response';
    282
    283             case SERIALIZATION_ERROR_UNDEFINED_ITEM_TYPE = 'exception.serialization.undefined_item_type';
    284
    285             // Service availability messages
    286             case SERVICE_AUTHORIZATION_NOT_AVAILABLE = 'service.authorization_not_available';
    287
    288             case SERVICE_HTTP_NOT_AVAILABLE = 'service.http_not_available';
    289
    290             case SERVICE_SCHEMA_VALIDATOR_NOT_AVAILABLE = 'service.schema_validator_not_available';
    291
    292             case SERVICE_STORE_REPOSITORY_NOT_AVAILABLE = 'service.store_repository_not_available';
    293
    294             case SERVICE_TUPLE_FILTER_NOT_AVAILABLE = 'service.tuple_filter_not_available';
    295
    296             case SERVICE_TUPLE_REPOSITORY_NOT_AVAILABLE = 'service.tuple_repository_not_available';
    297
    298             // Store validation messages
    299             case STORE_NAME_REQUIRED = 'store.name_required';
    300
    301             case STORE_NAME_TOO_LONG = 'store.name_too_long';
    302
    303             case STORE_NOT_FOUND = 'store.not_found';
    304
    305             // Translation system messages
    306             case TRANSLATION_FILE_NOT_FOUND = 'translation.file_not_found';
    307
    308             case TRANSLATION_UNSUPPORTED_FORMAT = 'translation.unsupported_format';
    309
    310             case TUPLE_NOT_FOUND = 'tuple.not_found';
    311
    312             // TupleOperation enum descriptions
    313             case TUPLE_OPERATION_DELETE_DESCRIPTION = 'tuple_operation.delete.description';
    314
    315             case TUPLE_OPERATION_WRITE_DESCRIPTION = 'tuple_operation.write.description';
    316
    317             case TUPLE_WRITE_DELETE_CONFLICT = 'tuple.write_delete_conflict';
    318
    319             case TUPLE_WRITTEN_TWICE = 'tuple.written_twice';
    320
    321             case YAML_CANNOT_READ_FILE = 'yaml.cannot_read_file';
    322
    323             // YAML parsing messages
    324             case YAML_FILE_DOES_NOT_EXIST = 'yaml.file_does_not_exist';
    325
    326             case YAML_INVALID_STRUCTURE = 'yaml.invalid_structure';
    327
    328             case YAML_INVALID_SYNTAX_EMPTY_KEY = 'yaml.invalid_syntax_empty_key';
    329
    330             case YAML_INVALID_SYNTAX_MISSING_COLON = 'yaml.invalid_syntax_missing_colon';
    331
    332             case YAML_INVALID_SYNTAX_MISSING_VALUE = 'yaml.invalid_syntax_missing_value';
    333
    334             /**
    335              * Get all message keys grouped by category.
    336              *
    337              * @return string[][]
    338              *
    339              * @psalm-return array{
    340              *     client: list{
    341              *         'client.no_last_request_found'
    342              *     },
    343              *     dsl: list{
    344              *         'dsl.parse_failed',
    345              *         'dsl.unrecognized_term',
    346              *         'dsl.unrecognized_line',
    347              *         'dsl.input_empty',
    348              *         'dsl.pattern_empty',
    349              *         'dsl.unbalanced_parentheses_closing',
    350              *         'dsl.unbalanced_parentheses_opening',
    351              *         'dsl.invalid_computed_userset',
    352              *         'dsl.invalid_computed_userset_relation',
    353              *         'dsl.input_too_large',
    354              *         'dsl.nesting_too_deep',
    355              *         'dsl.invalid_condition',
    356              *         'dsl.invalid_condition_parameter',
    357              *         'dsl.duplicate_condition',
    358              *         'dsl.duplicate_condition_parameter',
    359              *         'dsl.duplicate_relation',
    360              *         'dsl.duplicate_type'
    361              *     },
    362              *     auth: list{
    363              *         'auth.invalid_response_format',
    364              *         'auth.missing_required_fields',
    365              *         'auth.access_token_must_be_string',
    366              *         'auth.expires_in_must_be_integer',
    367              *         'auth.jwt.invalid_format',
    368              *         'auth.jwt.invalid_header',
    369              *         'auth.jwt.invalid_payload',
    370              *         'auth.jwt.missing_required_claims',
    371              *         'auth.jwt.token_expired',
    372              *         'auth.jwt.token_not_yet_valid',
    373              *         'auth.jwt.invalid_audience',
    374              *         'auth.jwt.invalid_issuer'
    375              *     },
    376              *     network: list{
    377              *         'network.error',
    378              *         'network.unexpected_status',
    379              *         'network.response_too_large',
    380              *         'network.continuation_token_repeated',
    381              *         'network.stream_line_too_large',
    382              *         'network.stream_no_results',
    383              *         'network.stream_stalled'
    384              *     },
    385              *     result: list{
    386              *         'result.success_no_error',
    387              *         'result.failure_no_value'
    388              *     },
    389              *     request: list{
    390              *         'request.store_id_empty',
    391              *         'request.store_id_invalid',
    392              *         'request.model_id_empty',
    393              *         'request.model_id_invalid',
    394              *         'request.transactional_limit_exceeded'
    395              *     },
    396              *     model: list{
    397              *         'model.invalid_tuple_key',
    398              *         'model.invalid_identifier_format',
    399              *         'model.typed_wildcard_type_empty',
    400              *         'model.source_info_file_empty',
    401              *         'model.leaf_missing_content',
    402              *         'model.store_mismatch',
    403              *         'model.condition_parameter_name_required',
    404              *         'model.duplicate_condition'
    405              *     },
    406              *     collection: list{
    407              *         'collection.undefined_item_type',
    408              *         'collection.invalid_item_type_interface',
    409              *         'collection.invalid_item_instance',
    410              *         'collection.invalid_value_type',
    411              *         'collection.key_must_be_string',
    412              *         'collection.invalid_position',
    413              *         'collection.invalid_key_type'
    414              *     },
    415              *     translation: list{
    416              *         'translation.file_not_found',
    417              *         'translation.unsupported_format'
    418              *     },
    419              *     yaml: list{
    420              *         'yaml.file_does_not_exist',
    421              *         'yaml.cannot_read_file',
    422              *         'yaml.invalid_syntax_missing_colon',
    423              *         'yaml.invalid_syntax_missing_value',
    424              *         'yaml.invalid_syntax_empty_key',
    425              *         'yaml.invalid_structure'
    426              *     },
    427              *     validation: list{
    428              *         'validation.batch_check_empty',
    429              *         'validation.invalid_correlation_id',
    430              *         'validation.batch_tuple_chunk_size_positive',
    431              *         'validation.batch_tuple_chunk_size_exceeded'
    432              *     },
    433              *     service: list{
    434              *         'service.http_not_available',
    435              *         'service.schema_validator_not_available',
    436              *         'service.tuple_filter_not_available',
    437              *         'service.store_repository_not_available',
    438              *         'service.tuple_repository_not_available',
    439              *         'service.authorization_not_available'
    440              *     },
    441              *     tuple: list{
    442              *         'tuple.not_found',
    443              *         'tuple.write_delete_conflict',
    444              *         'tuple.written_twice'
    445              *     },
    446              *     assertions: list{
    447              *         'assertions.empty_collection',
    448              *         'assertions.invalid_tuple_key',
    449              *         'assertions.none_stored',
    450              *         'assertions.result_missing'
    451              *     }
    452              * }
    453              */
    454             public static function getGroupedKeys(): array
    455             {
+   456    10x          return [
+   457    10x              'client' => [
+   458    10x                  self::NO_LAST_REQUEST_FOUND->value,
+   459    10x              ],
+   460    10x              'dsl' => [
+   461    10x                  self::DSL_PARSE_FAILED->value,
+   462    10x                  self::DSL_UNRECOGNIZED_TERM->value,
+   463    10x                  self::DSL_UNRECOGNIZED_LINE->value,
+   464    10x                  self::DSL_INPUT_EMPTY->value,
+   465    10x                  self::DSL_PATTERN_EMPTY->value,
+   466    10x                  self::DSL_UNBALANCED_PARENTHESES_CLOSING->value,
+   467    10x                  self::DSL_UNBALANCED_PARENTHESES_OPENING->value,
+   468    10x                  self::DSL_INVALID_COMPUTED_USERSET->value,
+   469    10x                  self::DSL_INVALID_COMPUTED_USERSET_RELATION->value,
+   470    10x                  self::DSL_INPUT_TOO_LARGE->value,
+   471    10x                  self::DSL_NESTING_TOO_DEEP->value,
+   472    10x                  self::DSL_INVALID_CONDITION->value,
+   473    10x                  self::DSL_INVALID_CONDITION_PARAMETER->value,
+   474    10x                  self::DSL_DUPLICATE_CONDITION->value,
+   475    10x                  self::DSL_DUPLICATE_CONDITION_PARAMETER->value,
+   476    10x                  self::DSL_DUPLICATE_RELATION->value,
+   477    10x                  self::DSL_DUPLICATE_TYPE->value,
+   478    10x              ],
+   479    10x              'auth' => [
+   480    10x                  self::AUTH_INVALID_RESPONSE_FORMAT->value,
+   481    10x                  self::AUTH_MISSING_REQUIRED_FIELDS->value,
+   482    10x                  self::AUTH_ACCESS_TOKEN_MUST_BE_STRING->value,
+   483    10x                  self::AUTH_EXPIRES_IN_MUST_BE_INTEGER->value,
+   484    10x                  self::JWT_INVALID_FORMAT->value,
+   485    10x                  self::JWT_INVALID_HEADER->value,
+   486    10x                  self::JWT_INVALID_PAYLOAD->value,
+   487    10x                  self::JWT_MISSING_REQUIRED_CLAIMS->value,
+   488    10x                  self::JWT_TOKEN_EXPIRED->value,
+   489    10x                  self::JWT_TOKEN_NOT_YET_VALID->value,
+   490    10x                  self::JWT_INVALID_AUDIENCE->value,
+   491    10x                  self::JWT_INVALID_ISSUER->value,
+   492    10x              ],
+   493    10x              'network' => [
+   494    10x                  self::NETWORK_ERROR->value,
+   495    10x                  self::NETWORK_UNEXPECTED_STATUS->value,
+   496    10x                  self::NETWORK_RESPONSE_TOO_LARGE->value,
+   497    10x                  self::NETWORK_CONTINUATION_TOKEN_REPEATED->value,
+   498    10x                  self::NETWORK_STREAM_LINE_TOO_LARGE->value,
+   499    10x                  self::NETWORK_STREAM_NO_RESULTS->value,
+   500    10x                  self::NETWORK_STREAM_STALLED->value,
+   501    10x              ],
+   502    10x              'result' => [
+   503    10x                  self::RESULT_SUCCESS_NO_ERROR->value,
+   504    10x                  self::RESULT_FAILURE_NO_VALUE->value,
+   505    10x              ],
+   506    10x              'request' => [
+   507    10x                  self::REQUEST_STORE_ID_EMPTY->value,
+   508    10x                  self::REQUEST_STORE_ID_INVALID->value,
+   509    10x                  self::REQUEST_MODEL_ID_EMPTY->value,
+   510    10x                  self::REQUEST_MODEL_ID_INVALID->value,
+   511    10x                  self::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED->value,
+   512    10x              ],
+   513    10x              'model' => [
+   514    10x                  self::MODEL_INVALID_TUPLE_KEY->value,
+   515    10x                  self::MODEL_INVALID_IDENTIFIER_FORMAT->value,
+   516    10x                  self::MODEL_TYPED_WILDCARD_TYPE_EMPTY->value,
+   517    10x                  self::MODEL_SOURCE_INFO_FILE_EMPTY->value,
+   518    10x                  self::MODEL_LEAF_MISSING_CONTENT->value,
+   519    10x                  self::MODEL_STORE_MISMATCH->value,
+   520    10x                  self::MODEL_CONDITION_PARAMETER_NAME_REQUIRED->value,
+   521    10x                  self::MODEL_DUPLICATE_CONDITION->value,
+   522    10x              ],
+   523    10x              'collection' => [
+   524    10x                  self::COLLECTION_UNDEFINED_ITEM_TYPE->value,
+   525    10x                  self::COLLECTION_INVALID_ITEM_TYPE_INTERFACE->value,
+   526    10x                  self::COLLECTION_INVALID_ITEM_INSTANCE->value,
+   527    10x                  self::COLLECTION_INVALID_VALUE_TYPE->value,
+   528    10x                  self::COLLECTION_KEY_MUST_BE_STRING->value,
+   529    10x                  self::COLLECTION_INVALID_POSITION->value,
+   530    10x                  self::COLLECTION_INVALID_KEY_TYPE->value,
+   531    10x              ],
+   532    10x              'translation' => [
+   533    10x                  self::TRANSLATION_FILE_NOT_FOUND->value,
+   534    10x                  self::TRANSLATION_UNSUPPORTED_FORMAT->value,
+   535    10x              ],
+   536    10x              'yaml' => [
+   537    10x                  self::YAML_FILE_DOES_NOT_EXIST->value,
+   538    10x                  self::YAML_CANNOT_READ_FILE->value,
+   539    10x                  self::YAML_INVALID_SYNTAX_MISSING_COLON->value,
+   540    10x                  self::YAML_INVALID_SYNTAX_MISSING_VALUE->value,
+   541    10x                  self::YAML_INVALID_SYNTAX_EMPTY_KEY->value,
+   542    10x                  self::YAML_INVALID_STRUCTURE->value,
+   543    10x              ],
+   544    10x              'validation' => [
+   545    10x                  self::INVALID_BATCH_CHECK_EMPTY->value,
+   546    10x                  self::INVALID_CORRELATION_ID->value,
+   547    10x                  self::BATCH_TUPLE_CHUNK_SIZE_POSITIVE->value,
+   548    10x                  self::BATCH_TUPLE_CHUNK_SIZE_EXCEEDED->value,
+   549    10x              ],
+   550    10x              'service' => [
+   551    10x                  self::SERVICE_HTTP_NOT_AVAILABLE->value,
+   552    10x                  self::SERVICE_SCHEMA_VALIDATOR_NOT_AVAILABLE->value,
+   553    10x                  self::SERVICE_TUPLE_FILTER_NOT_AVAILABLE->value,
+   554    10x                  self::SERVICE_STORE_REPOSITORY_NOT_AVAILABLE->value,
+   555    10x                  self::SERVICE_TUPLE_REPOSITORY_NOT_AVAILABLE->value,
+   556    10x                  self::SERVICE_AUTHORIZATION_NOT_AVAILABLE->value,
+   557    10x              ],
+   558    10x              'tuple' => [
+   559    10x                  self::TUPLE_NOT_FOUND->value,
+   560    10x                  self::TUPLE_WRITE_DELETE_CONFLICT->value,
+   561    10x                  self::TUPLE_WRITTEN_TWICE->value,
+   562    10x              ],
+   563    10x              'assertions' => [
+   564    10x                  self::ASSERTIONS_EMPTY_COLLECTION->value,
+   565    10x                  self::ASSERTIONS_INVALID_TUPLE_KEY->value,
+   566    10x                  self::ASSERTIONS_NONE_STORED->value,
+   567    10x                  self::ASSERTIONS_RESULT_MISSING->value,
+   568    10x              ],
+   569    10x          ];
    570             }
    571
    572             /**
    573              * Get the translation key for this message.
    574              */
    575             public function key(): string
    576             {
+   577  1807x          return $this->value;
    578             }
    579         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
