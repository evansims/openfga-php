[evansims/openfga-php](../../README.md) / [src](README.md) / `Messages.php`

# `src/Messages.php`

**100.0%** of lines covered: 119 of 119.

[View on GitHub](https://github.com/evansims/openfga-php/blob/30d9d7c7fbfc832435c220d05ad46545c90427a9/src/Messages.php) at `30d9d7c`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-22 | no change | 100.0% | [#194 feat: bound responses and retry waits; drop unused network classes](https://github.com/evansims/openfga-php/pull/194) |
| 2026-12-22 | no change | 100.0% | [#192 fix: harden the SDK against hostile servers and credential exposure](https://github.com/evansims/openfga-php/pull/192) |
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
     47             case AUTH_UNSUPPORTED_TOKEN_TYPE = 'auth.unsupported_token_type';
     48
     49             // User-friendly authentication messages
     50             case AUTH_USER_MESSAGE_TOKEN_EXPIRED = 'auth.user_message.token_expired';
     51
     52             case AUTH_USER_MESSAGE_TOKEN_INVALID = 'auth.user_message.token_invalid';
     53
     54             case AUTH_USER_MESSAGE_TOKEN_REQUEST_FAILED = 'auth.user_message.token_request_failed';
     55
     56             case BATCH_TUPLE_CHUNK_SIZE_EXCEEDED = 'validation.batch_tuple_chunk_size_exceeded';
     57
     58             // Batch tuple operation validation messages
     59             case BATCH_TUPLE_CHUNK_SIZE_POSITIVE = 'validation.batch_tuple_chunk_size_positive';
     60
     61             // Default Exception Messages for Error Enums
     62             // ClientError defaults
     63             case CLIENT_ERROR_AUTHENTICATION = 'exception.client.authentication';
     64
     65             case CLIENT_ERROR_CONFIGURATION = 'exception.client.configuration';
     66
     67             case CLIENT_ERROR_NETWORK = 'exception.client.network';
     68
     69             case CLIENT_ERROR_SERIALIZATION = 'exception.client.serialization';
     70
     71             case CLIENT_ERROR_VALIDATION = 'exception.client.validation';
     72
     73             case CLIENT_URL_REQUIRED = 'client.url_required';
     74
     75             case COLLECTION_INVALID_ITEM_INSTANCE = 'collection.invalid_item_instance';
     76
     77             case COLLECTION_INVALID_ITEM_TYPE_INTERFACE = 'collection.invalid_item_type_interface';
     78
     79             case COLLECTION_INVALID_KEY_TYPE = 'collection.invalid_key_type';
     80
     81             case COLLECTION_INVALID_POSITION = 'collection.invalid_position';
     82
     83             case COLLECTION_INVALID_VALUE_TYPE = 'collection.invalid_value_type';
     84
     85             case COLLECTION_KEY_MUST_BE_STRING = 'collection.key_must_be_string';
     86
     87             // Collection type validation messages
     88             case COLLECTION_UNDEFINED_ITEM_TYPE = 'collection.undefined_item_type';
     89
     90             // ConfigurationError defaults
     91             case CONFIG_ERROR_HTTP_CLIENT_MISSING = 'exception.config.http_client_missing';
     92
     93             case CONFIG_ERROR_HTTP_REQUEST_FACTORY_MISSING = 'exception.config.http_request_factory_missing';
     94
     95             case CONFIG_ERROR_HTTP_RESPONSE_FACTORY_MISSING = 'exception.config.http_response_factory_missing';
     96
     97             case CONFIG_ERROR_HTTP_STREAM_FACTORY_MISSING = 'exception.config.http_stream_factory_missing';
     98
     99             case CONFIG_ERROR_INVALID_LANGUAGE = 'exception.config.invalid_language';
    100
    101             case CONFIG_ERROR_INVALID_RETRY_COUNT = 'exception.config.invalid_retry_count';
    102
    103             case CONFIG_ERROR_INVALID_URL = 'exception.config.invalid_url';
    104
    105             // Consistency enum descriptions
    106             case CONSISTENCY_HIGHER_CONSISTENCY_DESCRIPTION = 'consistency.higher_consistency.description';
    107
    108             case CONSISTENCY_MINIMIZE_LATENCY_DESCRIPTION = 'consistency.minimize_latency.description';
    109
    110             case CONSISTENCY_UNSPECIFIED_DESCRIPTION = 'consistency.unspecified.description';
    111
    112             case DSL_DUPLICATE_CONDITION = 'dsl.duplicate_condition';
    113
    114             case DSL_DUPLICATE_CONDITION_PARAMETER = 'dsl.duplicate_condition_parameter';
    115
    116             case DSL_DUPLICATE_RELATION = 'dsl.duplicate_relation';
    117
    118             case DSL_DUPLICATE_TYPE = 'dsl.duplicate_type';
    119
    120             case DSL_INPUT_EMPTY = 'dsl.input_empty';
    121
    122             case DSL_INPUT_TOO_LARGE = 'dsl.input_too_large';
    123
    124             case DSL_INVALID_COMPUTED_USERSET = 'dsl.invalid_computed_userset';
    125
    126             case DSL_INVALID_COMPUTED_USERSET_RELATION = 'dsl.invalid_computed_userset_relation';
    127
    128             case DSL_INVALID_CONDITION = 'dsl.invalid_condition';
    129
    130             case DSL_INVALID_CONDITION_PARAMETER = 'dsl.invalid_condition_parameter';
    131
    132             case DSL_NESTING_TOO_DEEP = 'dsl.nesting_too_deep';
    133
    134             // DSL Transformer messages
    135             case DSL_PARSE_FAILED = 'dsl.parse_failed';
    136
    137             case DSL_PATTERN_EMPTY = 'dsl.pattern_empty';
    138
    139             case DSL_UNBALANCED_PARENTHESES_CLOSING = 'dsl.unbalanced_parentheses_closing';
    140
    141             case DSL_UNBALANCED_PARENTHESES_OPENING = 'dsl.unbalanced_parentheses_opening';
    142
    143             case DSL_UNRECOGNIZED_LINE = 'dsl.unrecognized_line';
    144
    145             case DSL_UNRECOGNIZED_TERM = 'dsl.unrecognized_term';
    146
    147             case HELPER_CLIENT_MISSING = 'client.helper_client_missing';
    148
    149             // Batch check validation messages
    150             case INVALID_BATCH_CHECK_EMPTY = 'validation.batch_check_empty';
    151
    152             case INVALID_CORRELATION_ID = 'validation.invalid_correlation_id';
    153
    154             case INVALID_CORRELATION_ID_DUPLICATE = 'validation.duplicate_correlation_id';
    155
    156             case JWT_INVALID_AUDIENCE = 'auth.jwt.invalid_audience';
    157
    158             // JWT validation messages
    159             case JWT_INVALID_FORMAT = 'auth.jwt.invalid_format';
    160
    161             case JWT_INVALID_HEADER = 'auth.jwt.invalid_header';
    162
    163             case JWT_INVALID_ISSUER = 'auth.jwt.invalid_issuer';
    164
    165             case JWT_INVALID_PAYLOAD = 'auth.jwt.invalid_payload';
    166
    167             case JWT_MISSING_REQUIRED_CLAIMS = 'auth.jwt.missing_required_claims';
    168
    169             case JWT_TOKEN_EXPIRED = 'auth.jwt.token_expired';
    170
    171             case JWT_TOKEN_NOT_YET_VALID = 'auth.jwt.token_not_yet_valid';
    172
    173             case MODEL_CONDITION_PARAMETER_NAME_REQUIRED = 'model.condition_parameter_name_required';
    174
    175             case MODEL_DUPLICATE_CONDITION = 'model.duplicate_condition';
    176
    177             case MODEL_DUPLICATE_TYPE = 'model.duplicate_type';
    178
    179             case MODEL_INVALID_IDENTIFIER_FORMAT = 'model.invalid_identifier_format';
    180
    181             // Model validation messages
    182             case MODEL_INVALID_TUPLE_KEY = 'model.invalid_tuple_key';
    183
    184             case MODEL_LEAF_MISSING_CONTENT = 'model.leaf_missing_content';
    185
    186             case MODEL_NO_MODELS_IN_STORE = 'model.no_models_in_store';
    187
    188             case MODEL_SOURCE_INFO_FILE_EMPTY = 'model.source_info_file_empty';
    189
    190             case MODEL_STORE_MISMATCH = 'model.store_mismatch';
    191
    192             case MODEL_TYPE_DEFINITIONS_EMPTY = 'model.type_definitions_empty';
    193
    194             case MODEL_TYPED_WILDCARD_TYPE_EMPTY = 'model.typed_wildcard_type_empty';
    195
    196             // Network messages
    197             case NETWORK_CONTINUATION_TOKEN_REPEATED = 'network.continuation_token_repeated';
    198
    199             case NETWORK_ERROR = 'network.error';
    200
    201             // NetworkError defaults
    202             case NETWORK_ERROR_CONFLICT = 'exception.network.conflict';
    203
    204             case NETWORK_ERROR_FORBIDDEN = 'exception.network.forbidden';
    205
    206             case NETWORK_ERROR_INVALID = 'exception.network.invalid';
    207
    208             case NETWORK_ERROR_REQUEST = 'exception.network.request';
    209
    210             case NETWORK_ERROR_SERVER = 'exception.network.server';
    211
    212             case NETWORK_ERROR_TIMEOUT = 'exception.network.timeout';
    213
    214             case NETWORK_ERROR_UNAUTHENTICATED = 'exception.network.unauthenticated';
    215
    216             case NETWORK_ERROR_UNDEFINED_ENDPOINT = 'exception.network.undefined_endpoint';
    217
    218             case NETWORK_ERROR_UNEXPECTED = 'exception.network.unexpected';
    219
    220             case NETWORK_LISTING_NO_RESULTS = 'network.listing_no_results';
    221
    222             case NETWORK_OPERATION_RESPONSE_TOO_LARGE = 'network.operation_response_too_large';
    223
    224             case NETWORK_RESPONSE_TOO_LARGE = 'network.response_too_large';
    225
    226             case NETWORK_STREAM_LINE_TOO_LARGE = 'network.stream_line_too_large';
    227
    228             case NETWORK_STREAM_NO_RESULTS = 'network.stream_no_results';
    229
    230             case NETWORK_STREAM_STALLED = 'network.stream_stalled';
    231
    232             case NETWORK_UNEXPECTED_STATUS = 'network.unexpected_status';
    233
    234             // Client validation messages
    235             case NO_LAST_REQUEST_FOUND = 'client.no_last_request_found';
    236
    237             case REQUEST_AUTHZEN_PAGE_LIMIT_INVALID = 'request.authzen_page_limit_invalid';
    238
    239             case REQUEST_CONTINUATION_TOKEN_EMPTY = 'request.continuation_token_empty';
    240
    241             case REQUEST_INVALID_ENCODING = 'request.invalid_encoding';
    242
    243             case REQUEST_MODEL_ID_EMPTY = 'request.model_id_empty';
    244
    245             case REQUEST_MODEL_ID_INVALID = 'request.model_id_invalid';
    246
    247             case REQUEST_OBJECT_EMPTY = 'request.object_empty';
    248
    249             case REQUEST_OBJECT_TYPE_EMPTY = 'request.object_type_empty';
    250
    251             case REQUEST_PAGE_SIZE_INVALID = 'request.page_size_invalid';
    252
    253             case REQUEST_RELATION_EMPTY = 'request.relation_empty';
    254
    255             // Request validation messages
    256             case REQUEST_STORE_ID_EMPTY = 'request.store_id_empty';
    257
    258             case REQUEST_STORE_ID_INVALID = 'request.store_id_invalid';
    259
    260             case REQUEST_STORE_NAME_EMPTY = 'request.store_name_empty';
    261
    262             case REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED = 'request.transactional_limit_exceeded';
    263
    264             case REQUEST_TYPE_EMPTY = 'request.type_empty';
    265
    266             case REQUEST_USER_EMPTY = 'request.user_empty';
    267
    268             case RESPONSE_UNEXPECTED_TYPE = 'response.unexpected_type';
    269
    270             case RESULT_FAILURE_NO_VALUE = 'result.failure_no_value';
    271
    272             // Result pattern messages
    273             case RESULT_SUCCESS_NO_ERROR = 'result.success_no_error';
    274
    275             // Schema validation messages
    276             case SCHEMA_CLASS_NOT_FOUND = 'schema.class_not_found';
    277
    278             case SCHEMA_ITEM_TYPE_NOT_FOUND = 'schema.item_type_not_found';
    279
    280             case SCHEMA_VALUE_NOT_ACCEPTED = 'schema.value_not_accepted';
    281
    282             // SerializationError defaults
    283             case SERIALIZATION_ERROR_COULD_NOT_ADD_ITEMS = 'exception.serialization.could_not_add_items_to_collection';
    284
    285             case SERIALIZATION_ERROR_EMPTY_COLLECTION = 'exception.serialization.empty_collection';
    286
    287             case SERIALIZATION_ERROR_INVALID_ITEM_TYPE = 'exception.serialization.invalid_item_type';
    288
    289             case SERIALIZATION_ERROR_MISSING_REQUIRED_PARAM = 'exception.serialization.missing_required_constructor_parameter';
    290
    291             case SERIALIZATION_ERROR_RESPONSE = 'exception.serialization.response';
    292
    293             case SERIALIZATION_ERROR_UNDEFINED_ITEM_TYPE = 'exception.serialization.undefined_item_type';
    294
    295             // Service availability messages
    296             case SERVICE_AUTHORIZATION_NOT_AVAILABLE = 'service.authorization_not_available';
    297
    298             case SERVICE_HTTP_NOT_AVAILABLE = 'service.http_not_available';
    299
    300             case SERVICE_SCHEMA_VALIDATOR_NOT_AVAILABLE = 'service.schema_validator_not_available';
    301
    302             case SERVICE_STORE_REPOSITORY_NOT_AVAILABLE = 'service.store_repository_not_available';
    303
    304             case SERVICE_TUPLE_FILTER_NOT_AVAILABLE = 'service.tuple_filter_not_available';
    305
    306             case SERVICE_TUPLE_REPOSITORY_NOT_AVAILABLE = 'service.tuple_repository_not_available';
    307
    308             // Store validation messages
    309             case STORE_NAME_REQUIRED = 'store.name_required';
    310
    311             case STORE_NAME_TOO_LONG = 'store.name_too_long';
    312
    313             case STORE_NOT_FOUND = 'store.not_found';
    314
    315             // Translation system messages
    316             case TRANSLATION_FILE_NOT_FOUND = 'translation.file_not_found';
    317
    318             case TRANSLATION_UNSUPPORTED_FORMAT = 'translation.unsupported_format';
    319
    320             case TUPLE_NOT_FOUND = 'tuple.not_found';
    321
    322             // TupleOperation enum descriptions
    323             case TUPLE_OPERATION_DELETE_DESCRIPTION = 'tuple_operation.delete.description';
    324
    325             case TUPLE_OPERATION_WRITE_DESCRIPTION = 'tuple_operation.write.description';
    326
    327             case TUPLE_WRITE_DELETE_CONFLICT = 'tuple.write_delete_conflict';
    328
    329             case TUPLE_WRITTEN_TWICE = 'tuple.written_twice';
    330
    331             case YAML_CANNOT_READ_FILE = 'yaml.cannot_read_file';
    332
    333             // YAML parsing messages
    334             case YAML_FILE_DOES_NOT_EXIST = 'yaml.file_does_not_exist';
    335
    336             case YAML_INVALID_STRUCTURE = 'yaml.invalid_structure';
    337
    338             case YAML_INVALID_SYNTAX_EMPTY_KEY = 'yaml.invalid_syntax_empty_key';
    339
    340             case YAML_INVALID_SYNTAX_MISSING_COLON = 'yaml.invalid_syntax_missing_colon';
    341
    342             case YAML_INVALID_SYNTAX_MISSING_VALUE = 'yaml.invalid_syntax_missing_value';
    343
    344             /**
    345              * Get all message keys grouped by category.
    346              *
    347              * @return string[][]
    348              *
    349              * @psalm-return array{
    350              *     client: list{
    351              *         'client.no_last_request_found'
    352              *     },
    353              *     dsl: list{
    354              *         'dsl.parse_failed',
    355              *         'dsl.unrecognized_term',
    356              *         'dsl.unrecognized_line',
    357              *         'dsl.input_empty',
    358              *         'dsl.pattern_empty',
    359              *         'dsl.unbalanced_parentheses_closing',
    360              *         'dsl.unbalanced_parentheses_opening',
    361              *         'dsl.invalid_computed_userset',
    362              *         'dsl.invalid_computed_userset_relation',
    363              *         'dsl.input_too_large',
    364              *         'dsl.nesting_too_deep',
    365              *         'dsl.invalid_condition',
    366              *         'dsl.invalid_condition_parameter',
    367              *         'dsl.duplicate_condition',
    368              *         'dsl.duplicate_condition_parameter',
    369              *         'dsl.duplicate_relation',
    370              *         'dsl.duplicate_type'
    371              *     },
    372              *     auth: list{
    373              *         'auth.invalid_response_format',
    374              *         'auth.missing_required_fields',
    375              *         'auth.access_token_must_be_string',
    376              *         'auth.expires_in_must_be_integer',
    377              *         'auth.unsupported_token_type',
    378              *         'auth.jwt.invalid_format',
    379              *         'auth.jwt.invalid_header',
    380              *         'auth.jwt.invalid_payload',
    381              *         'auth.jwt.missing_required_claims',
    382              *         'auth.jwt.token_expired',
    383              *         'auth.jwt.token_not_yet_valid',
    384              *         'auth.jwt.invalid_audience',
    385              *         'auth.jwt.invalid_issuer'
    386              *     },
    387              *     network: list{
    388              *         'network.error',
    389              *         'network.unexpected_status',
    390              *         'network.response_too_large',
    391              *         'network.operation_response_too_large',
    392              *         'network.continuation_token_repeated',
    393              *         'network.listing_no_results',
    394              *         'network.stream_line_too_large',
    395              *         'network.stream_no_results',
    396              *         'network.stream_stalled'
    397              *     },
    398              *     result: list{
    399              *         'result.success_no_error',
    400              *         'result.failure_no_value'
    401              *     },
    402              *     request: list{
    403              *         'request.store_id_empty',
    404              *         'request.store_id_invalid',
    405              *         'request.model_id_empty',
    406              *         'request.model_id_invalid',
    407              *         'request.transactional_limit_exceeded',
    408              *         'request.invalid_encoding'
    409              *     },
    410              *     model: list{
    411              *         'model.invalid_tuple_key',
    412              *         'model.invalid_identifier_format',
    413              *         'model.typed_wildcard_type_empty',
    414              *         'model.source_info_file_empty',
    415              *         'model.leaf_missing_content',
    416              *         'model.store_mismatch',
    417              *         'model.condition_parameter_name_required',
    418              *         'model.duplicate_condition'
    419              *     },
    420              *     collection: list{
    421              *         'collection.undefined_item_type',
    422              *         'collection.invalid_item_type_interface',
    423              *         'collection.invalid_item_instance',
    424              *         'collection.invalid_value_type',
    425              *         'collection.key_must_be_string',
    426              *         'collection.invalid_position',
    427              *         'collection.invalid_key_type'
    428              *     },
    429              *     translation: list{
    430              *         'translation.file_not_found',
    431              *         'translation.unsupported_format'
    432              *     },
    433              *     yaml: list{
    434              *         'yaml.file_does_not_exist',
    435              *         'yaml.cannot_read_file',
    436              *         'yaml.invalid_syntax_missing_colon',
    437              *         'yaml.invalid_syntax_missing_value',
    438              *         'yaml.invalid_syntax_empty_key',
    439              *         'yaml.invalid_structure'
    440              *     },
    441              *     validation: list{
    442              *         'validation.batch_check_empty',
    443              *         'validation.invalid_correlation_id',
    444              *         'validation.batch_tuple_chunk_size_positive',
    445              *         'validation.batch_tuple_chunk_size_exceeded'
    446              *     },
    447              *     service: list{
    448              *         'service.http_not_available',
    449              *         'service.schema_validator_not_available',
    450              *         'service.tuple_filter_not_available',
    451              *         'service.store_repository_not_available',
    452              *         'service.tuple_repository_not_available',
    453              *         'service.authorization_not_available'
    454              *     },
    455              *     tuple: list{
    456              *         'tuple.not_found',
    457              *         'tuple.write_delete_conflict',
    458              *         'tuple.written_twice'
    459              *     },
    460              *     assertions: list{
    461              *         'assertions.empty_collection',
    462              *         'assertions.invalid_tuple_key',
    463              *         'assertions.none_stored',
    464              *         'assertions.result_missing'
    465              *     }
    466              * }
    467              */
    468             public static function getGroupedKeys(): array
    469             {
+   470    10x          return [
+   471    10x              'client' => [
+   472    10x                  self::NO_LAST_REQUEST_FOUND->value,
+   473    10x              ],
+   474    10x              'dsl' => [
+   475    10x                  self::DSL_PARSE_FAILED->value,
+   476    10x                  self::DSL_UNRECOGNIZED_TERM->value,
+   477    10x                  self::DSL_UNRECOGNIZED_LINE->value,
+   478    10x                  self::DSL_INPUT_EMPTY->value,
+   479    10x                  self::DSL_PATTERN_EMPTY->value,
+   480    10x                  self::DSL_UNBALANCED_PARENTHESES_CLOSING->value,
+   481    10x                  self::DSL_UNBALANCED_PARENTHESES_OPENING->value,
+   482    10x                  self::DSL_INVALID_COMPUTED_USERSET->value,
+   483    10x                  self::DSL_INVALID_COMPUTED_USERSET_RELATION->value,
+   484    10x                  self::DSL_INPUT_TOO_LARGE->value,
+   485    10x                  self::DSL_NESTING_TOO_DEEP->value,
+   486    10x                  self::DSL_INVALID_CONDITION->value,
+   487    10x                  self::DSL_INVALID_CONDITION_PARAMETER->value,
+   488    10x                  self::DSL_DUPLICATE_CONDITION->value,
+   489    10x                  self::DSL_DUPLICATE_CONDITION_PARAMETER->value,
+   490    10x                  self::DSL_DUPLICATE_RELATION->value,
+   491    10x                  self::DSL_DUPLICATE_TYPE->value,
+   492    10x              ],
+   493    10x              'auth' => [
+   494    10x                  self::AUTH_INVALID_RESPONSE_FORMAT->value,
+   495    10x                  self::AUTH_MISSING_REQUIRED_FIELDS->value,
+   496    10x                  self::AUTH_ACCESS_TOKEN_MUST_BE_STRING->value,
+   497    10x                  self::AUTH_EXPIRES_IN_MUST_BE_INTEGER->value,
+   498    10x                  self::AUTH_UNSUPPORTED_TOKEN_TYPE->value,
+   499    10x                  self::JWT_INVALID_FORMAT->value,
+   500    10x                  self::JWT_INVALID_HEADER->value,
+   501    10x                  self::JWT_INVALID_PAYLOAD->value,
+   502    10x                  self::JWT_MISSING_REQUIRED_CLAIMS->value,
+   503    10x                  self::JWT_TOKEN_EXPIRED->value,
+   504    10x                  self::JWT_TOKEN_NOT_YET_VALID->value,
+   505    10x                  self::JWT_INVALID_AUDIENCE->value,
+   506    10x                  self::JWT_INVALID_ISSUER->value,
+   507    10x              ],
+   508    10x              'network' => [
+   509    10x                  self::NETWORK_ERROR->value,
+   510    10x                  self::NETWORK_UNEXPECTED_STATUS->value,
+   511    10x                  self::NETWORK_RESPONSE_TOO_LARGE->value,
+   512    10x                  self::NETWORK_OPERATION_RESPONSE_TOO_LARGE->value,
+   513    10x                  self::NETWORK_CONTINUATION_TOKEN_REPEATED->value,
+   514    10x                  self::NETWORK_LISTING_NO_RESULTS->value,
+   515    10x                  self::NETWORK_STREAM_LINE_TOO_LARGE->value,
+   516    10x                  self::NETWORK_STREAM_NO_RESULTS->value,
+   517    10x                  self::NETWORK_STREAM_STALLED->value,
+   518    10x              ],
+   519    10x              'result' => [
+   520    10x                  self::RESULT_SUCCESS_NO_ERROR->value,
+   521    10x                  self::RESULT_FAILURE_NO_VALUE->value,
+   522    10x              ],
+   523    10x              'request' => [
+   524    10x                  self::REQUEST_STORE_ID_EMPTY->value,
+   525    10x                  self::REQUEST_STORE_ID_INVALID->value,
+   526    10x                  self::REQUEST_MODEL_ID_EMPTY->value,
+   527    10x                  self::REQUEST_MODEL_ID_INVALID->value,
+   528    10x                  self::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED->value,
+   529    10x                  self::REQUEST_INVALID_ENCODING->value,
+   530    10x              ],
+   531    10x              'model' => [
+   532    10x                  self::MODEL_INVALID_TUPLE_KEY->value,
+   533    10x                  self::MODEL_INVALID_IDENTIFIER_FORMAT->value,
+   534    10x                  self::MODEL_TYPED_WILDCARD_TYPE_EMPTY->value,
+   535    10x                  self::MODEL_SOURCE_INFO_FILE_EMPTY->value,
+   536    10x                  self::MODEL_LEAF_MISSING_CONTENT->value,
+   537    10x                  self::MODEL_STORE_MISMATCH->value,
+   538    10x                  self::MODEL_CONDITION_PARAMETER_NAME_REQUIRED->value,
+   539    10x                  self::MODEL_DUPLICATE_CONDITION->value,
+   540    10x              ],
+   541    10x              'collection' => [
+   542    10x                  self::COLLECTION_UNDEFINED_ITEM_TYPE->value,
+   543    10x                  self::COLLECTION_INVALID_ITEM_TYPE_INTERFACE->value,
+   544    10x                  self::COLLECTION_INVALID_ITEM_INSTANCE->value,
+   545    10x                  self::COLLECTION_INVALID_VALUE_TYPE->value,
+   546    10x                  self::COLLECTION_KEY_MUST_BE_STRING->value,
+   547    10x                  self::COLLECTION_INVALID_POSITION->value,
+   548    10x                  self::COLLECTION_INVALID_KEY_TYPE->value,
+   549    10x              ],
+   550    10x              'translation' => [
+   551    10x                  self::TRANSLATION_FILE_NOT_FOUND->value,
+   552    10x                  self::TRANSLATION_UNSUPPORTED_FORMAT->value,
+   553    10x              ],
+   554    10x              'yaml' => [
+   555    10x                  self::YAML_FILE_DOES_NOT_EXIST->value,
+   556    10x                  self::YAML_CANNOT_READ_FILE->value,
+   557    10x                  self::YAML_INVALID_SYNTAX_MISSING_COLON->value,
+   558    10x                  self::YAML_INVALID_SYNTAX_MISSING_VALUE->value,
+   559    10x                  self::YAML_INVALID_SYNTAX_EMPTY_KEY->value,
+   560    10x                  self::YAML_INVALID_STRUCTURE->value,
+   561    10x              ],
+   562    10x              'validation' => [
+   563    10x                  self::INVALID_BATCH_CHECK_EMPTY->value,
+   564    10x                  self::INVALID_CORRELATION_ID->value,
+   565    10x                  self::BATCH_TUPLE_CHUNK_SIZE_POSITIVE->value,
+   566    10x                  self::BATCH_TUPLE_CHUNK_SIZE_EXCEEDED->value,
+   567    10x              ],
+   568    10x              'service' => [
+   569    10x                  self::SERVICE_HTTP_NOT_AVAILABLE->value,
+   570    10x                  self::SERVICE_SCHEMA_VALIDATOR_NOT_AVAILABLE->value,
+   571    10x                  self::SERVICE_TUPLE_FILTER_NOT_AVAILABLE->value,
+   572    10x                  self::SERVICE_STORE_REPOSITORY_NOT_AVAILABLE->value,
+   573    10x                  self::SERVICE_TUPLE_REPOSITORY_NOT_AVAILABLE->value,
+   574    10x                  self::SERVICE_AUTHORIZATION_NOT_AVAILABLE->value,
+   575    10x              ],
+   576    10x              'tuple' => [
+   577    10x                  self::TUPLE_NOT_FOUND->value,
+   578    10x                  self::TUPLE_WRITE_DELETE_CONFLICT->value,
+   579    10x                  self::TUPLE_WRITTEN_TWICE->value,
+   580    10x              ],
+   581    10x              'assertions' => [
+   582    10x                  self::ASSERTIONS_EMPTY_COLLECTION->value,
+   583    10x                  self::ASSERTIONS_INVALID_TUPLE_KEY->value,
+   584    10x                  self::ASSERTIONS_NONE_STORED->value,
+   585    10x                  self::ASSERTIONS_RESULT_MISSING->value,
+   586    10x              ],
+   587    10x          ];
    588             }
    589
    590             /**
    591              * Get the translation key for this message.
    592              *
    593              * @return string The dotted key, for example 'assertions.empty_collection'
    594              */
    595             public function key(): string
    596             {
+   597  1899x          return $this->value;
    598             }
    599         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
