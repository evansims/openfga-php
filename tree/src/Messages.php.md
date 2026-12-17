[evansims/openfga-php](../../README.md) / [src](README.md) / `Messages.php`

# `src/Messages.php`

**100.0%** of lines covered: 115 of 115.

[View on GitHub](https://github.com/evansims/openfga-php/blob/3e3e6b4db0466c6a253835d5cd7c16b6f6e3e693/src/Messages.php) at `3e3e6b4`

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
     71             case COLLECTION_INVALID_ITEM_INSTANCE = 'collection.invalid_item_instance';
     72
     73             case COLLECTION_INVALID_ITEM_TYPE_INTERFACE = 'collection.invalid_item_type_interface';
     74
     75             case COLLECTION_INVALID_KEY_TYPE = 'collection.invalid_key_type';
     76
     77             case COLLECTION_INVALID_POSITION = 'collection.invalid_position';
     78
     79             case COLLECTION_INVALID_VALUE_TYPE = 'collection.invalid_value_type';
     80
     81             case COLLECTION_KEY_MUST_BE_STRING = 'collection.key_must_be_string';
     82
     83             // Collection type validation messages
     84             case COLLECTION_UNDEFINED_ITEM_TYPE = 'collection.undefined_item_type';
     85
     86             // ConfigurationError defaults
     87             case CONFIG_ERROR_HTTP_CLIENT_MISSING = 'exception.config.http_client_missing';
     88
     89             case CONFIG_ERROR_HTTP_REQUEST_FACTORY_MISSING = 'exception.config.http_request_factory_missing';
     90
     91             case CONFIG_ERROR_HTTP_RESPONSE_FACTORY_MISSING = 'exception.config.http_response_factory_missing';
     92
     93             case CONFIG_ERROR_HTTP_STREAM_FACTORY_MISSING = 'exception.config.http_stream_factory_missing';
     94
     95             case CONFIG_ERROR_INVALID_LANGUAGE = 'exception.config.invalid_language';
     96
     97             case CONFIG_ERROR_INVALID_RETRY_COUNT = 'exception.config.invalid_retry_count';
     98
     99             case CONFIG_ERROR_INVALID_URL = 'exception.config.invalid_url';
    100
    101             // Consistency enum descriptions
    102             case CONSISTENCY_HIGHER_CONSISTENCY_DESCRIPTION = 'consistency.higher_consistency.description';
    103
    104             case CONSISTENCY_MINIMIZE_LATENCY_DESCRIPTION = 'consistency.minimize_latency.description';
    105
    106             case CONSISTENCY_UNSPECIFIED_DESCRIPTION = 'consistency.unspecified.description';
    107
    108             case DSL_DUPLICATE_CONDITION = 'dsl.duplicate_condition';
    109
    110             case DSL_DUPLICATE_CONDITION_PARAMETER = 'dsl.duplicate_condition_parameter';
    111
    112             case DSL_DUPLICATE_RELATION = 'dsl.duplicate_relation';
    113
    114             case DSL_DUPLICATE_TYPE = 'dsl.duplicate_type';
    115
    116             case DSL_INPUT_EMPTY = 'dsl.input_empty';
    117
    118             case DSL_INPUT_TOO_LARGE = 'dsl.input_too_large';
    119
    120             case DSL_INVALID_COMPUTED_USERSET = 'dsl.invalid_computed_userset';
    121
    122             case DSL_INVALID_COMPUTED_USERSET_RELATION = 'dsl.invalid_computed_userset_relation';
    123
    124             case DSL_INVALID_CONDITION = 'dsl.invalid_condition';
    125
    126             case DSL_INVALID_CONDITION_PARAMETER = 'dsl.invalid_condition_parameter';
    127
    128             case DSL_NESTING_TOO_DEEP = 'dsl.nesting_too_deep';
    129
    130             // DSL Transformer messages
    131             case DSL_PARSE_FAILED = 'dsl.parse_failed';
    132
    133             case DSL_PATTERN_EMPTY = 'dsl.pattern_empty';
    134
    135             case DSL_UNBALANCED_PARENTHESES_CLOSING = 'dsl.unbalanced_parentheses_closing';
    136
    137             case DSL_UNBALANCED_PARENTHESES_OPENING = 'dsl.unbalanced_parentheses_opening';
    138
    139             case DSL_UNRECOGNIZED_LINE = 'dsl.unrecognized_line';
    140
    141             case DSL_UNRECOGNIZED_TERM = 'dsl.unrecognized_term';
    142
    143             // Batch check validation messages
    144             case INVALID_BATCH_CHECK_EMPTY = 'validation.batch_check_empty';
    145
    146             case INVALID_CORRELATION_ID = 'validation.invalid_correlation_id';
    147
    148             case JWT_INVALID_AUDIENCE = 'auth.jwt.invalid_audience';
    149
    150             // JWT validation messages
    151             case JWT_INVALID_FORMAT = 'auth.jwt.invalid_format';
    152
    153             case JWT_INVALID_HEADER = 'auth.jwt.invalid_header';
    154
    155             case JWT_INVALID_ISSUER = 'auth.jwt.invalid_issuer';
    156
    157             case JWT_INVALID_PAYLOAD = 'auth.jwt.invalid_payload';
    158
    159             case JWT_MISSING_REQUIRED_CLAIMS = 'auth.jwt.missing_required_claims';
    160
    161             case JWT_TOKEN_EXPIRED = 'auth.jwt.token_expired';
    162
    163             case JWT_TOKEN_NOT_YET_VALID = 'auth.jwt.token_not_yet_valid';
    164
    165             case MODEL_CONDITION_PARAMETER_NAME_REQUIRED = 'model.condition_parameter_name_required';
    166
    167             case MODEL_DUPLICATE_CONDITION = 'model.duplicate_condition';
    168
    169             case MODEL_DUPLICATE_TYPE = 'model.duplicate_type';
    170
    171             case MODEL_INVALID_IDENTIFIER_FORMAT = 'model.invalid_identifier_format';
    172
    173             // Model validation messages
    174             case MODEL_INVALID_TUPLE_KEY = 'model.invalid_tuple_key';
    175
    176             case MODEL_LEAF_MISSING_CONTENT = 'model.leaf_missing_content';
    177
    178             case MODEL_NO_MODELS_IN_STORE = 'model.no_models_in_store';
    179
    180             case MODEL_SOURCE_INFO_FILE_EMPTY = 'model.source_info_file_empty';
    181
    182             case MODEL_STORE_MISMATCH = 'model.store_mismatch';
    183
    184             case MODEL_TYPE_DEFINITIONS_EMPTY = 'model.type_definitions_empty';
    185
    186             case MODEL_TYPED_WILDCARD_TYPE_EMPTY = 'model.typed_wildcard_type_empty';
    187
    188             // Network messages
    189             case NETWORK_CONTINUATION_TOKEN_REPEATED = 'network.continuation_token_repeated';
    190
    191             case NETWORK_ERROR = 'network.error';
    192
    193             // NetworkError defaults
    194             case NETWORK_ERROR_CONFLICT = 'exception.network.conflict';
    195
    196             case NETWORK_ERROR_FORBIDDEN = 'exception.network.forbidden';
    197
    198             case NETWORK_ERROR_INVALID = 'exception.network.invalid';
    199
    200             case NETWORK_ERROR_REQUEST = 'exception.network.request';
    201
    202             case NETWORK_ERROR_SERVER = 'exception.network.server';
    203
    204             case NETWORK_ERROR_TIMEOUT = 'exception.network.timeout';
    205
    206             case NETWORK_ERROR_UNAUTHENTICATED = 'exception.network.unauthenticated';
    207
    208             case NETWORK_ERROR_UNDEFINED_ENDPOINT = 'exception.network.undefined_endpoint';
    209
    210             case NETWORK_ERROR_UNEXPECTED = 'exception.network.unexpected';
    211
    212             case NETWORK_RESPONSE_TOO_LARGE = 'network.response_too_large';
    213
    214             case NETWORK_STREAM_LINE_TOO_LARGE = 'network.stream_line_too_large';
    215
    216             case NETWORK_STREAM_NO_RESULTS = 'network.stream_no_results';
    217
    218             case NETWORK_STREAM_STALLED = 'network.stream_stalled';
    219
    220             case NETWORK_UNEXPECTED_STATUS = 'network.unexpected_status';
    221
    222             // Client validation messages
    223             case NO_LAST_REQUEST_FOUND = 'client.no_last_request_found';
    224
    225             case REQUEST_AUTHZEN_PAGE_LIMIT_INVALID = 'request.authzen_page_limit_invalid';
    226
    227             case REQUEST_CONTINUATION_TOKEN_EMPTY = 'request.continuation_token_empty';
    228
    229             case REQUEST_MODEL_ID_EMPTY = 'request.model_id_empty';
    230
    231             case REQUEST_MODEL_ID_INVALID = 'request.model_id_invalid';
    232
    233             case REQUEST_OBJECT_EMPTY = 'request.object_empty';
    234
    235             case REQUEST_OBJECT_TYPE_EMPTY = 'request.object_type_empty';
    236
    237             case REQUEST_PAGE_SIZE_INVALID = 'request.page_size_invalid';
    238
    239             case REQUEST_RELATION_EMPTY = 'request.relation_empty';
    240
    241             // Request validation messages
    242             case REQUEST_STORE_ID_EMPTY = 'request.store_id_empty';
    243
    244             case REQUEST_STORE_ID_INVALID = 'request.store_id_invalid';
    245
    246             case REQUEST_STORE_NAME_EMPTY = 'request.store_name_empty';
    247
    248             case REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED = 'request.transactional_limit_exceeded';
    249
    250             case REQUEST_TYPE_EMPTY = 'request.type_empty';
    251
    252             case REQUEST_USER_EMPTY = 'request.user_empty';
    253
    254             case RESPONSE_UNEXPECTED_TYPE = 'response.unexpected_type';
    255
    256             case RESULT_FAILURE_NO_VALUE = 'result.failure_no_value';
    257
    258             // Result pattern messages
    259             case RESULT_SUCCESS_NO_ERROR = 'result.success_no_error';
    260
    261             // Schema validation messages
    262             case SCHEMA_CLASS_NOT_FOUND = 'schema.class_not_found';
    263
    264             case SCHEMA_ITEM_TYPE_NOT_FOUND = 'schema.item_type_not_found';
    265
    266             // SerializationError defaults
    267             case SERIALIZATION_ERROR_COULD_NOT_ADD_ITEMS = 'exception.serialization.could_not_add_items_to_collection';
    268
    269             case SERIALIZATION_ERROR_EMPTY_COLLECTION = 'exception.serialization.empty_collection';
    270
    271             case SERIALIZATION_ERROR_INVALID_ITEM_TYPE = 'exception.serialization.invalid_item_type';
    272
    273             case SERIALIZATION_ERROR_MISSING_REQUIRED_PARAM = 'exception.serialization.missing_required_constructor_parameter';
    274
    275             case SERIALIZATION_ERROR_RESPONSE = 'exception.serialization.response';
    276
    277             case SERIALIZATION_ERROR_UNDEFINED_ITEM_TYPE = 'exception.serialization.undefined_item_type';
    278
    279             // Service availability messages
    280             case SERVICE_AUTHORIZATION_NOT_AVAILABLE = 'service.authorization_not_available';
    281
    282             case SERVICE_HTTP_NOT_AVAILABLE = 'service.http_not_available';
    283
    284             case SERVICE_SCHEMA_VALIDATOR_NOT_AVAILABLE = 'service.schema_validator_not_available';
    285
    286             case SERVICE_STORE_REPOSITORY_NOT_AVAILABLE = 'service.store_repository_not_available';
    287
    288             case SERVICE_TUPLE_FILTER_NOT_AVAILABLE = 'service.tuple_filter_not_available';
    289
    290             case SERVICE_TUPLE_REPOSITORY_NOT_AVAILABLE = 'service.tuple_repository_not_available';
    291
    292             // Store validation messages
    293             case STORE_NAME_REQUIRED = 'store.name_required';
    294
    295             case STORE_NAME_TOO_LONG = 'store.name_too_long';
    296
    297             case STORE_NOT_FOUND = 'store.not_found';
    298
    299             // Translation system messages
    300             case TRANSLATION_FILE_NOT_FOUND = 'translation.file_not_found';
    301
    302             case TRANSLATION_UNSUPPORTED_FORMAT = 'translation.unsupported_format';
    303
    304             case TUPLE_NOT_FOUND = 'tuple.not_found';
    305
    306             // TupleOperation enum descriptions
    307             case TUPLE_OPERATION_DELETE_DESCRIPTION = 'tuple_operation.delete.description';
    308
    309             case TUPLE_OPERATION_WRITE_DESCRIPTION = 'tuple_operation.write.description';
    310
    311             case TUPLE_WRITE_DELETE_CONFLICT = 'tuple.write_delete_conflict';
    312
    313             case TUPLE_WRITTEN_TWICE = 'tuple.written_twice';
    314
    315             case YAML_CANNOT_READ_FILE = 'yaml.cannot_read_file';
    316
    317             // YAML parsing messages
    318             case YAML_FILE_DOES_NOT_EXIST = 'yaml.file_does_not_exist';
    319
    320             case YAML_INVALID_STRUCTURE = 'yaml.invalid_structure';
    321
    322             case YAML_INVALID_SYNTAX_EMPTY_KEY = 'yaml.invalid_syntax_empty_key';
    323
    324             case YAML_INVALID_SYNTAX_MISSING_COLON = 'yaml.invalid_syntax_missing_colon';
    325
    326             case YAML_INVALID_SYNTAX_MISSING_VALUE = 'yaml.invalid_syntax_missing_value';
    327
    328             /**
    329              * Get all message keys grouped by category.
    330              *
    331              * @return string[][]
    332              *
    333              * @psalm-return array{
    334              *     client: list{
    335              *         'client.no_last_request_found'
    336              *     },
    337              *     dsl: list{
    338              *         'dsl.parse_failed',
    339              *         'dsl.unrecognized_term',
    340              *         'dsl.unrecognized_line',
    341              *         'dsl.input_empty',
    342              *         'dsl.pattern_empty',
    343              *         'dsl.unbalanced_parentheses_closing',
    344              *         'dsl.unbalanced_parentheses_opening',
    345              *         'dsl.invalid_computed_userset',
    346              *         'dsl.invalid_computed_userset_relation',
    347              *         'dsl.input_too_large',
    348              *         'dsl.nesting_too_deep',
    349              *         'dsl.invalid_condition',
    350              *         'dsl.invalid_condition_parameter',
    351              *         'dsl.duplicate_condition',
    352              *         'dsl.duplicate_condition_parameter',
    353              *         'dsl.duplicate_relation',
    354              *         'dsl.duplicate_type'
    355              *     },
    356              *     auth: list{
    357              *         'auth.invalid_response_format',
    358              *         'auth.missing_required_fields',
    359              *         'auth.access_token_must_be_string',
    360              *         'auth.expires_in_must_be_integer',
    361              *         'auth.jwt.invalid_format',
    362              *         'auth.jwt.invalid_header',
    363              *         'auth.jwt.invalid_payload',
    364              *         'auth.jwt.missing_required_claims',
    365              *         'auth.jwt.token_expired',
    366              *         'auth.jwt.token_not_yet_valid',
    367              *         'auth.jwt.invalid_audience',
    368              *         'auth.jwt.invalid_issuer'
    369              *     },
    370              *     network: list{
    371              *         'network.error',
    372              *         'network.unexpected_status',
    373              *         'network.response_too_large',
    374              *         'network.continuation_token_repeated',
    375              *         'network.stream_line_too_large',
    376              *         'network.stream_no_results',
    377              *         'network.stream_stalled'
    378              *     },
    379              *     result: list{
    380              *         'result.success_no_error',
    381              *         'result.failure_no_value'
    382              *     },
    383              *     request: list{
    384              *         'request.store_id_empty',
    385              *         'request.store_id_invalid',
    386              *         'request.model_id_empty',
    387              *         'request.model_id_invalid',
    388              *         'request.transactional_limit_exceeded'
    389              *     },
    390              *     model: list{
    391              *         'model.invalid_tuple_key',
    392              *         'model.invalid_identifier_format',
    393              *         'model.typed_wildcard_type_empty',
    394              *         'model.source_info_file_empty',
    395              *         'model.leaf_missing_content',
    396              *         'model.store_mismatch',
    397              *         'model.condition_parameter_name_required',
    398              *         'model.duplicate_condition'
    399              *     },
    400              *     collection: list{
    401              *         'collection.undefined_item_type',
    402              *         'collection.invalid_item_type_interface',
    403              *         'collection.invalid_item_instance',
    404              *         'collection.invalid_value_type',
    405              *         'collection.key_must_be_string',
    406              *         'collection.invalid_position',
    407              *         'collection.invalid_key_type'
    408              *     },
    409              *     translation: list{
    410              *         'translation.file_not_found',
    411              *         'translation.unsupported_format'
    412              *     },
    413              *     yaml: list{
    414              *         'yaml.file_does_not_exist',
    415              *         'yaml.cannot_read_file',
    416              *         'yaml.invalid_syntax_missing_colon',
    417              *         'yaml.invalid_syntax_missing_value',
    418              *         'yaml.invalid_syntax_empty_key',
    419              *         'yaml.invalid_structure'
    420              *     },
    421              *     validation: list{
    422              *         'validation.batch_check_empty',
    423              *         'validation.invalid_correlation_id',
    424              *         'validation.batch_tuple_chunk_size_positive',
    425              *         'validation.batch_tuple_chunk_size_exceeded'
    426              *     },
    427              *     service: list{
    428              *         'service.http_not_available',
    429              *         'service.schema_validator_not_available',
    430              *         'service.tuple_filter_not_available',
    431              *         'service.store_repository_not_available',
    432              *         'service.tuple_repository_not_available',
    433              *         'service.authorization_not_available'
    434              *     },
    435              *     tuple: list{
    436              *         'tuple.not_found',
    437              *         'tuple.write_delete_conflict',
    438              *         'tuple.written_twice'
    439              *     },
    440              *     assertions: list{
    441              *         'assertions.empty_collection',
    442              *         'assertions.invalid_tuple_key',
    443              *         'assertions.none_stored',
    444              *         'assertions.result_missing'
    445              *     }
    446              * }
    447              */
    448             public static function getGroupedKeys(): array
    449             {
+   450    10x          return [
+   451    10x              'client' => [
+   452    10x                  self::NO_LAST_REQUEST_FOUND->value,
+   453    10x              ],
+   454    10x              'dsl' => [
+   455    10x                  self::DSL_PARSE_FAILED->value,
+   456    10x                  self::DSL_UNRECOGNIZED_TERM->value,
+   457    10x                  self::DSL_UNRECOGNIZED_LINE->value,
+   458    10x                  self::DSL_INPUT_EMPTY->value,
+   459    10x                  self::DSL_PATTERN_EMPTY->value,
+   460    10x                  self::DSL_UNBALANCED_PARENTHESES_CLOSING->value,
+   461    10x                  self::DSL_UNBALANCED_PARENTHESES_OPENING->value,
+   462    10x                  self::DSL_INVALID_COMPUTED_USERSET->value,
+   463    10x                  self::DSL_INVALID_COMPUTED_USERSET_RELATION->value,
+   464    10x                  self::DSL_INPUT_TOO_LARGE->value,
+   465    10x                  self::DSL_NESTING_TOO_DEEP->value,
+   466    10x                  self::DSL_INVALID_CONDITION->value,
+   467    10x                  self::DSL_INVALID_CONDITION_PARAMETER->value,
+   468    10x                  self::DSL_DUPLICATE_CONDITION->value,
+   469    10x                  self::DSL_DUPLICATE_CONDITION_PARAMETER->value,
+   470    10x                  self::DSL_DUPLICATE_RELATION->value,
+   471    10x                  self::DSL_DUPLICATE_TYPE->value,
+   472    10x              ],
+   473    10x              'auth' => [
+   474    10x                  self::AUTH_INVALID_RESPONSE_FORMAT->value,
+   475    10x                  self::AUTH_MISSING_REQUIRED_FIELDS->value,
+   476    10x                  self::AUTH_ACCESS_TOKEN_MUST_BE_STRING->value,
+   477    10x                  self::AUTH_EXPIRES_IN_MUST_BE_INTEGER->value,
+   478    10x                  self::JWT_INVALID_FORMAT->value,
+   479    10x                  self::JWT_INVALID_HEADER->value,
+   480    10x                  self::JWT_INVALID_PAYLOAD->value,
+   481    10x                  self::JWT_MISSING_REQUIRED_CLAIMS->value,
+   482    10x                  self::JWT_TOKEN_EXPIRED->value,
+   483    10x                  self::JWT_TOKEN_NOT_YET_VALID->value,
+   484    10x                  self::JWT_INVALID_AUDIENCE->value,
+   485    10x                  self::JWT_INVALID_ISSUER->value,
+   486    10x              ],
+   487    10x              'network' => [
+   488    10x                  self::NETWORK_ERROR->value,
+   489    10x                  self::NETWORK_UNEXPECTED_STATUS->value,
+   490    10x                  self::NETWORK_RESPONSE_TOO_LARGE->value,
+   491    10x                  self::NETWORK_CONTINUATION_TOKEN_REPEATED->value,
+   492    10x                  self::NETWORK_STREAM_LINE_TOO_LARGE->value,
+   493    10x                  self::NETWORK_STREAM_NO_RESULTS->value,
+   494    10x                  self::NETWORK_STREAM_STALLED->value,
+   495    10x              ],
+   496    10x              'result' => [
+   497    10x                  self::RESULT_SUCCESS_NO_ERROR->value,
+   498    10x                  self::RESULT_FAILURE_NO_VALUE->value,
+   499    10x              ],
+   500    10x              'request' => [
+   501    10x                  self::REQUEST_STORE_ID_EMPTY->value,
+   502    10x                  self::REQUEST_STORE_ID_INVALID->value,
+   503    10x                  self::REQUEST_MODEL_ID_EMPTY->value,
+   504    10x                  self::REQUEST_MODEL_ID_INVALID->value,
+   505    10x                  self::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED->value,
+   506    10x              ],
+   507    10x              'model' => [
+   508    10x                  self::MODEL_INVALID_TUPLE_KEY->value,
+   509    10x                  self::MODEL_INVALID_IDENTIFIER_FORMAT->value,
+   510    10x                  self::MODEL_TYPED_WILDCARD_TYPE_EMPTY->value,
+   511    10x                  self::MODEL_SOURCE_INFO_FILE_EMPTY->value,
+   512    10x                  self::MODEL_LEAF_MISSING_CONTENT->value,
+   513    10x                  self::MODEL_STORE_MISMATCH->value,
+   514    10x                  self::MODEL_CONDITION_PARAMETER_NAME_REQUIRED->value,
+   515    10x                  self::MODEL_DUPLICATE_CONDITION->value,
+   516    10x              ],
+   517    10x              'collection' => [
+   518    10x                  self::COLLECTION_UNDEFINED_ITEM_TYPE->value,
+   519    10x                  self::COLLECTION_INVALID_ITEM_TYPE_INTERFACE->value,
+   520    10x                  self::COLLECTION_INVALID_ITEM_INSTANCE->value,
+   521    10x                  self::COLLECTION_INVALID_VALUE_TYPE->value,
+   522    10x                  self::COLLECTION_KEY_MUST_BE_STRING->value,
+   523    10x                  self::COLLECTION_INVALID_POSITION->value,
+   524    10x                  self::COLLECTION_INVALID_KEY_TYPE->value,
+   525    10x              ],
+   526    10x              'translation' => [
+   527    10x                  self::TRANSLATION_FILE_NOT_FOUND->value,
+   528    10x                  self::TRANSLATION_UNSUPPORTED_FORMAT->value,
+   529    10x              ],
+   530    10x              'yaml' => [
+   531    10x                  self::YAML_FILE_DOES_NOT_EXIST->value,
+   532    10x                  self::YAML_CANNOT_READ_FILE->value,
+   533    10x                  self::YAML_INVALID_SYNTAX_MISSING_COLON->value,
+   534    10x                  self::YAML_INVALID_SYNTAX_MISSING_VALUE->value,
+   535    10x                  self::YAML_INVALID_SYNTAX_EMPTY_KEY->value,
+   536    10x                  self::YAML_INVALID_STRUCTURE->value,
+   537    10x              ],
+   538    10x              'validation' => [
+   539    10x                  self::INVALID_BATCH_CHECK_EMPTY->value,
+   540    10x                  self::INVALID_CORRELATION_ID->value,
+   541    10x                  self::BATCH_TUPLE_CHUNK_SIZE_POSITIVE->value,
+   542    10x                  self::BATCH_TUPLE_CHUNK_SIZE_EXCEEDED->value,
+   543    10x              ],
+   544    10x              'service' => [
+   545    10x                  self::SERVICE_HTTP_NOT_AVAILABLE->value,
+   546    10x                  self::SERVICE_SCHEMA_VALIDATOR_NOT_AVAILABLE->value,
+   547    10x                  self::SERVICE_TUPLE_FILTER_NOT_AVAILABLE->value,
+   548    10x                  self::SERVICE_STORE_REPOSITORY_NOT_AVAILABLE->value,
+   549    10x                  self::SERVICE_TUPLE_REPOSITORY_NOT_AVAILABLE->value,
+   550    10x                  self::SERVICE_AUTHORIZATION_NOT_AVAILABLE->value,
+   551    10x              ],
+   552    10x              'tuple' => [
+   553    10x                  self::TUPLE_NOT_FOUND->value,
+   554    10x                  self::TUPLE_WRITE_DELETE_CONFLICT->value,
+   555    10x                  self::TUPLE_WRITTEN_TWICE->value,
+   556    10x              ],
+   557    10x              'assertions' => [
+   558    10x                  self::ASSERTIONS_EMPTY_COLLECTION->value,
+   559    10x                  self::ASSERTIONS_INVALID_TUPLE_KEY->value,
+   560    10x                  self::ASSERTIONS_NONE_STORED->value,
+   561    10x                  self::ASSERTIONS_RESULT_MISSING->value,
+   562    10x              ],
+   563    10x          ];
    564             }
    565
    566             /**
    567              * Get the translation key for this message.
    568              */
    569             public function key(): string
    570             {
+   571  1702x          return $this->value;
    572             }
    573         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
