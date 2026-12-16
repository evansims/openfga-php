[evansims/openfga-php](../../README.md) / [src](README.md) / `Messages.php`

# `src/Messages.php`

**100.0%** of lines covered: 114 of 114.

[View on GitHub](https://github.com/evansims/openfga-php/blob/471fa586f6f3ec67442b803b95db5960ee285ec2/src/Messages.php) at `471fa58`

## Uncovered lines

None.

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
    216             case NETWORK_STREAM_STALLED = 'network.stream_stalled';
    217
    218             case NETWORK_UNEXPECTED_STATUS = 'network.unexpected_status';
    219
    220             // Client validation messages
    221             case NO_LAST_REQUEST_FOUND = 'client.no_last_request_found';
    222
    223             case REQUEST_CONTINUATION_TOKEN_EMPTY = 'request.continuation_token_empty';
    224
    225             case REQUEST_MODEL_ID_EMPTY = 'request.model_id_empty';
    226
    227             case REQUEST_MODEL_ID_INVALID = 'request.model_id_invalid';
    228
    229             case REQUEST_OBJECT_EMPTY = 'request.object_empty';
    230
    231             case REQUEST_OBJECT_TYPE_EMPTY = 'request.object_type_empty';
    232
    233             case REQUEST_PAGE_SIZE_INVALID = 'request.page_size_invalid';
    234
    235             case REQUEST_RELATION_EMPTY = 'request.relation_empty';
    236
    237             // Request validation messages
    238             case REQUEST_STORE_ID_EMPTY = 'request.store_id_empty';
    239
    240             case REQUEST_STORE_ID_INVALID = 'request.store_id_invalid';
    241
    242             case REQUEST_STORE_NAME_EMPTY = 'request.store_name_empty';
    243
    244             case REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED = 'request.transactional_limit_exceeded';
    245
    246             case REQUEST_TYPE_EMPTY = 'request.type_empty';
    247
    248             case REQUEST_USER_EMPTY = 'request.user_empty';
    249
    250             case RESPONSE_UNEXPECTED_TYPE = 'response.unexpected_type';
    251
    252             case RESULT_FAILURE_NO_VALUE = 'result.failure_no_value';
    253
    254             // Result pattern messages
    255             case RESULT_SUCCESS_NO_ERROR = 'result.success_no_error';
    256
    257             // Schema validation messages
    258             case SCHEMA_CLASS_NOT_FOUND = 'schema.class_not_found';
    259
    260             case SCHEMA_ITEM_TYPE_NOT_FOUND = 'schema.item_type_not_found';
    261
    262             // SerializationError defaults
    263             case SERIALIZATION_ERROR_COULD_NOT_ADD_ITEMS = 'exception.serialization.could_not_add_items_to_collection';
    264
    265             case SERIALIZATION_ERROR_EMPTY_COLLECTION = 'exception.serialization.empty_collection';
    266
    267             case SERIALIZATION_ERROR_INVALID_ITEM_TYPE = 'exception.serialization.invalid_item_type';
    268
    269             case SERIALIZATION_ERROR_MISSING_REQUIRED_PARAM = 'exception.serialization.missing_required_constructor_parameter';
    270
    271             case SERIALIZATION_ERROR_RESPONSE = 'exception.serialization.response';
    272
    273             case SERIALIZATION_ERROR_UNDEFINED_ITEM_TYPE = 'exception.serialization.undefined_item_type';
    274
    275             // Service availability messages
    276             case SERVICE_AUTHORIZATION_NOT_AVAILABLE = 'service.authorization_not_available';
    277
    278             case SERVICE_HTTP_NOT_AVAILABLE = 'service.http_not_available';
    279
    280             case SERVICE_SCHEMA_VALIDATOR_NOT_AVAILABLE = 'service.schema_validator_not_available';
    281
    282             case SERVICE_STORE_REPOSITORY_NOT_AVAILABLE = 'service.store_repository_not_available';
    283
    284             case SERVICE_TUPLE_FILTER_NOT_AVAILABLE = 'service.tuple_filter_not_available';
    285
    286             case SERVICE_TUPLE_REPOSITORY_NOT_AVAILABLE = 'service.tuple_repository_not_available';
    287
    288             // Store validation messages
    289             case STORE_NAME_REQUIRED = 'store.name_required';
    290
    291             case STORE_NAME_TOO_LONG = 'store.name_too_long';
    292
    293             case STORE_NOT_FOUND = 'store.not_found';
    294
    295             // Translation system messages
    296             case TRANSLATION_FILE_NOT_FOUND = 'translation.file_not_found';
    297
    298             case TRANSLATION_UNSUPPORTED_FORMAT = 'translation.unsupported_format';
    299
    300             case TUPLE_NOT_FOUND = 'tuple.not_found';
    301
    302             // TupleOperation enum descriptions
    303             case TUPLE_OPERATION_DELETE_DESCRIPTION = 'tuple_operation.delete.description';
    304
    305             case TUPLE_OPERATION_WRITE_DESCRIPTION = 'tuple_operation.write.description';
    306
    307             case TUPLE_WRITE_DELETE_CONFLICT = 'tuple.write_delete_conflict';
    308
    309             case TUPLE_WRITTEN_TWICE = 'tuple.written_twice';
    310
    311             case YAML_CANNOT_READ_FILE = 'yaml.cannot_read_file';
    312
    313             // YAML parsing messages
    314             case YAML_FILE_DOES_NOT_EXIST = 'yaml.file_does_not_exist';
    315
    316             case YAML_INVALID_STRUCTURE = 'yaml.invalid_structure';
    317
    318             case YAML_INVALID_SYNTAX_EMPTY_KEY = 'yaml.invalid_syntax_empty_key';
    319
    320             case YAML_INVALID_SYNTAX_MISSING_COLON = 'yaml.invalid_syntax_missing_colon';
    321
    322             case YAML_INVALID_SYNTAX_MISSING_VALUE = 'yaml.invalid_syntax_missing_value';
    323
    324             /**
    325              * Get all message keys grouped by category.
    326              *
    327              * @return string[][]
    328              *
    329              * @psalm-return array{
    330              *     client: list{
    331              *         'client.no_last_request_found'
    332              *     },
    333              *     dsl: list{
    334              *         'dsl.parse_failed',
    335              *         'dsl.unrecognized_term',
    336              *         'dsl.unrecognized_line',
    337              *         'dsl.input_empty',
    338              *         'dsl.pattern_empty',
    339              *         'dsl.unbalanced_parentheses_closing',
    340              *         'dsl.unbalanced_parentheses_opening',
    341              *         'dsl.invalid_computed_userset',
    342              *         'dsl.invalid_computed_userset_relation',
    343              *         'dsl.input_too_large',
    344              *         'dsl.nesting_too_deep',
    345              *         'dsl.invalid_condition',
    346              *         'dsl.invalid_condition_parameter',
    347              *         'dsl.duplicate_condition',
    348              *         'dsl.duplicate_condition_parameter',
    349              *         'dsl.duplicate_relation',
    350              *         'dsl.duplicate_type'
    351              *     },
    352              *     auth: list{
    353              *         'auth.invalid_response_format',
    354              *         'auth.missing_required_fields',
    355              *         'auth.access_token_must_be_string',
    356              *         'auth.expires_in_must_be_integer',
    357              *         'auth.jwt.invalid_format',
    358              *         'auth.jwt.invalid_header',
    359              *         'auth.jwt.invalid_payload',
    360              *         'auth.jwt.missing_required_claims',
    361              *         'auth.jwt.token_expired',
    362              *         'auth.jwt.token_not_yet_valid',
    363              *         'auth.jwt.invalid_audience',
    364              *         'auth.jwt.invalid_issuer'
    365              *     },
    366              *     network: list{
    367              *         'network.error',
    368              *         'network.unexpected_status',
    369              *         'network.response_too_large',
    370              *         'network.continuation_token_repeated',
    371              *         'network.stream_line_too_large',
    372              *         'network.stream_stalled'
    373              *     },
    374              *     result: list{
    375              *         'result.success_no_error',
    376              *         'result.failure_no_value'
    377              *     },
    378              *     request: list{
    379              *         'request.store_id_empty',
    380              *         'request.store_id_invalid',
    381              *         'request.model_id_empty',
    382              *         'request.model_id_invalid',
    383              *         'request.transactional_limit_exceeded'
    384              *     },
    385              *     model: list{
    386              *         'model.invalid_tuple_key',
    387              *         'model.invalid_identifier_format',
    388              *         'model.typed_wildcard_type_empty',
    389              *         'model.source_info_file_empty',
    390              *         'model.leaf_missing_content',
    391              *         'model.store_mismatch',
    392              *         'model.condition_parameter_name_required',
    393              *         'model.duplicate_condition'
    394              *     },
    395              *     collection: list{
    396              *         'collection.undefined_item_type',
    397              *         'collection.invalid_item_type_interface',
    398              *         'collection.invalid_item_instance',
    399              *         'collection.invalid_value_type',
    400              *         'collection.key_must_be_string',
    401              *         'collection.invalid_position',
    402              *         'collection.invalid_key_type'
    403              *     },
    404              *     translation: list{
    405              *         'translation.file_not_found',
    406              *         'translation.unsupported_format'
    407              *     },
    408              *     yaml: list{
    409              *         'yaml.file_does_not_exist',
    410              *         'yaml.cannot_read_file',
    411              *         'yaml.invalid_syntax_missing_colon',
    412              *         'yaml.invalid_syntax_missing_value',
    413              *         'yaml.invalid_syntax_empty_key',
    414              *         'yaml.invalid_structure'
    415              *     },
    416              *     validation: list{
    417              *         'validation.batch_check_empty',
    418              *         'validation.invalid_correlation_id',
    419              *         'validation.batch_tuple_chunk_size_positive',
    420              *         'validation.batch_tuple_chunk_size_exceeded'
    421              *     },
    422              *     service: list{
    423              *         'service.http_not_available',
    424              *         'service.schema_validator_not_available',
    425              *         'service.tuple_filter_not_available',
    426              *         'service.store_repository_not_available',
    427              *         'service.tuple_repository_not_available',
    428              *         'service.authorization_not_available'
    429              *     },
    430              *     tuple: list{
    431              *         'tuple.not_found',
    432              *         'tuple.write_delete_conflict',
    433              *         'tuple.written_twice'
    434              *     },
    435              *     assertions: list{
    436              *         'assertions.empty_collection',
    437              *         'assertions.invalid_tuple_key',
    438              *         'assertions.none_stored',
    439              *         'assertions.result_missing'
    440              *     }
    441              * }
    442              */
    443             public static function getGroupedKeys(): array
    444             {
+   445    10x          return [
+   446    10x              'client' => [
+   447    10x                  self::NO_LAST_REQUEST_FOUND->value,
+   448    10x              ],
+   449    10x              'dsl' => [
+   450    10x                  self::DSL_PARSE_FAILED->value,
+   451    10x                  self::DSL_UNRECOGNIZED_TERM->value,
+   452    10x                  self::DSL_UNRECOGNIZED_LINE->value,
+   453    10x                  self::DSL_INPUT_EMPTY->value,
+   454    10x                  self::DSL_PATTERN_EMPTY->value,
+   455    10x                  self::DSL_UNBALANCED_PARENTHESES_CLOSING->value,
+   456    10x                  self::DSL_UNBALANCED_PARENTHESES_OPENING->value,
+   457    10x                  self::DSL_INVALID_COMPUTED_USERSET->value,
+   458    10x                  self::DSL_INVALID_COMPUTED_USERSET_RELATION->value,
+   459    10x                  self::DSL_INPUT_TOO_LARGE->value,
+   460    10x                  self::DSL_NESTING_TOO_DEEP->value,
+   461    10x                  self::DSL_INVALID_CONDITION->value,
+   462    10x                  self::DSL_INVALID_CONDITION_PARAMETER->value,
+   463    10x                  self::DSL_DUPLICATE_CONDITION->value,
+   464    10x                  self::DSL_DUPLICATE_CONDITION_PARAMETER->value,
+   465    10x                  self::DSL_DUPLICATE_RELATION->value,
+   466    10x                  self::DSL_DUPLICATE_TYPE->value,
+   467    10x              ],
+   468    10x              'auth' => [
+   469    10x                  self::AUTH_INVALID_RESPONSE_FORMAT->value,
+   470    10x                  self::AUTH_MISSING_REQUIRED_FIELDS->value,
+   471    10x                  self::AUTH_ACCESS_TOKEN_MUST_BE_STRING->value,
+   472    10x                  self::AUTH_EXPIRES_IN_MUST_BE_INTEGER->value,
+   473    10x                  self::JWT_INVALID_FORMAT->value,
+   474    10x                  self::JWT_INVALID_HEADER->value,
+   475    10x                  self::JWT_INVALID_PAYLOAD->value,
+   476    10x                  self::JWT_MISSING_REQUIRED_CLAIMS->value,
+   477    10x                  self::JWT_TOKEN_EXPIRED->value,
+   478    10x                  self::JWT_TOKEN_NOT_YET_VALID->value,
+   479    10x                  self::JWT_INVALID_AUDIENCE->value,
+   480    10x                  self::JWT_INVALID_ISSUER->value,
+   481    10x              ],
+   482    10x              'network' => [
+   483    10x                  self::NETWORK_ERROR->value,
+   484    10x                  self::NETWORK_UNEXPECTED_STATUS->value,
+   485    10x                  self::NETWORK_RESPONSE_TOO_LARGE->value,
+   486    10x                  self::NETWORK_CONTINUATION_TOKEN_REPEATED->value,
+   487    10x                  self::NETWORK_STREAM_LINE_TOO_LARGE->value,
+   488    10x                  self::NETWORK_STREAM_STALLED->value,
+   489    10x              ],
+   490    10x              'result' => [
+   491    10x                  self::RESULT_SUCCESS_NO_ERROR->value,
+   492    10x                  self::RESULT_FAILURE_NO_VALUE->value,
+   493    10x              ],
+   494    10x              'request' => [
+   495    10x                  self::REQUEST_STORE_ID_EMPTY->value,
+   496    10x                  self::REQUEST_STORE_ID_INVALID->value,
+   497    10x                  self::REQUEST_MODEL_ID_EMPTY->value,
+   498    10x                  self::REQUEST_MODEL_ID_INVALID->value,
+   499    10x                  self::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED->value,
+   500    10x              ],
+   501    10x              'model' => [
+   502    10x                  self::MODEL_INVALID_TUPLE_KEY->value,
+   503    10x                  self::MODEL_INVALID_IDENTIFIER_FORMAT->value,
+   504    10x                  self::MODEL_TYPED_WILDCARD_TYPE_EMPTY->value,
+   505    10x                  self::MODEL_SOURCE_INFO_FILE_EMPTY->value,
+   506    10x                  self::MODEL_LEAF_MISSING_CONTENT->value,
+   507    10x                  self::MODEL_STORE_MISMATCH->value,
+   508    10x                  self::MODEL_CONDITION_PARAMETER_NAME_REQUIRED->value,
+   509    10x                  self::MODEL_DUPLICATE_CONDITION->value,
+   510    10x              ],
+   511    10x              'collection' => [
+   512    10x                  self::COLLECTION_UNDEFINED_ITEM_TYPE->value,
+   513    10x                  self::COLLECTION_INVALID_ITEM_TYPE_INTERFACE->value,
+   514    10x                  self::COLLECTION_INVALID_ITEM_INSTANCE->value,
+   515    10x                  self::COLLECTION_INVALID_VALUE_TYPE->value,
+   516    10x                  self::COLLECTION_KEY_MUST_BE_STRING->value,
+   517    10x                  self::COLLECTION_INVALID_POSITION->value,
+   518    10x                  self::COLLECTION_INVALID_KEY_TYPE->value,
+   519    10x              ],
+   520    10x              'translation' => [
+   521    10x                  self::TRANSLATION_FILE_NOT_FOUND->value,
+   522    10x                  self::TRANSLATION_UNSUPPORTED_FORMAT->value,
+   523    10x              ],
+   524    10x              'yaml' => [
+   525    10x                  self::YAML_FILE_DOES_NOT_EXIST->value,
+   526    10x                  self::YAML_CANNOT_READ_FILE->value,
+   527    10x                  self::YAML_INVALID_SYNTAX_MISSING_COLON->value,
+   528    10x                  self::YAML_INVALID_SYNTAX_MISSING_VALUE->value,
+   529    10x                  self::YAML_INVALID_SYNTAX_EMPTY_KEY->value,
+   530    10x                  self::YAML_INVALID_STRUCTURE->value,
+   531    10x              ],
+   532    10x              'validation' => [
+   533    10x                  self::INVALID_BATCH_CHECK_EMPTY->value,
+   534    10x                  self::INVALID_CORRELATION_ID->value,
+   535    10x                  self::BATCH_TUPLE_CHUNK_SIZE_POSITIVE->value,
+   536    10x                  self::BATCH_TUPLE_CHUNK_SIZE_EXCEEDED->value,
+   537    10x              ],
+   538    10x              'service' => [
+   539    10x                  self::SERVICE_HTTP_NOT_AVAILABLE->value,
+   540    10x                  self::SERVICE_SCHEMA_VALIDATOR_NOT_AVAILABLE->value,
+   541    10x                  self::SERVICE_TUPLE_FILTER_NOT_AVAILABLE->value,
+   542    10x                  self::SERVICE_STORE_REPOSITORY_NOT_AVAILABLE->value,
+   543    10x                  self::SERVICE_TUPLE_REPOSITORY_NOT_AVAILABLE->value,
+   544    10x                  self::SERVICE_AUTHORIZATION_NOT_AVAILABLE->value,
+   545    10x              ],
+   546    10x              'tuple' => [
+   547    10x                  self::TUPLE_NOT_FOUND->value,
+   548    10x                  self::TUPLE_WRITE_DELETE_CONFLICT->value,
+   549    10x                  self::TUPLE_WRITTEN_TWICE->value,
+   550    10x              ],
+   551    10x              'assertions' => [
+   552    10x                  self::ASSERTIONS_EMPTY_COLLECTION->value,
+   553    10x                  self::ASSERTIONS_INVALID_TUPLE_KEY->value,
+   554    10x                  self::ASSERTIONS_NONE_STORED->value,
+   555    10x                  self::ASSERTIONS_RESULT_MISSING->value,
+   556    10x              ],
+   557    10x          ];
    558             }
    559
    560             /**
    561              * Get the translation key for this message.
    562              */
    563             public function key(): string
    564             {
+   565  1524x          return $this->value;
    566             }
    567         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
