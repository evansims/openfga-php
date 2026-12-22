# Messages

Centralized message keys for all exception messages in the OpenFGA PHP SDK. This enum provides type-safe access to all translatable message keys used throughout the library for exceptions, error messages, and user-facing text. Messages are organized by category and support parameter substitution for dynamic content through the translation system. All message keys map to translations in the translation files located in the translations/ directory, supporting multiple locales for internationalization.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Constants](#constants)
- [Cases](#cases)
- [Translation Tables](#translation-tables)
- [Methods](#methods)

- [`key()`](#key)

</details>

## Namespace

`OpenFGA`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Messages.php)

## Implements

- `UnitEnum`
- `BackedEnum`

## Constants

| Name                                         | Value                                                            | Description |
| -------------------------------------------- | ---------------------------------------------------------------- | ----------- |
| `ASSERTIONS_EMPTY_COLLECTION`                | `assertions.empty_collection`                                    |             |
| `ASSERTIONS_INVALID_TUPLE_KEY`               | `assertions.invalid_tuple_key`                                   |             |
| `ASSERTIONS_NONE_STORED`                     | `assertions.none_stored`                                         |             |
| `ASSERTIONS_RESULT_MISSING`                  | `assertions.result_missing`                                      |             |
| `AUTH_ACCESS_TOKEN_MUST_BE_STRING`           | `auth.access_token_must_be_string`                               |             |
| `AUTH_ERROR_TOKEN_EXPIRED`                   | `exception.auth.token_expired`                                   |             |
| `AUTH_ERROR_TOKEN_INVALID`                   | `exception.auth.token_invalid`                                   |             |
| `AUTH_ERROR_TOKEN_REQUEST_FAILED`            | `exception.auth.token_request_failed`                            |             |
| `AUTH_EXPIRES_IN_MUST_BE_INTEGER`            | `auth.expires_in_must_be_integer`                                |             |
| `AUTH_INVALID_RESPONSE_FORMAT`               | `auth.invalid_response_format`                                   |             |
| `AUTH_MISSING_REQUIRED_FIELDS`               | `auth.missing_required_fields`                                   |             |
| `AUTH_UNSUPPORTED_TOKEN_TYPE`                | `auth.unsupported_token_type`                                    |             |
| `AUTH_USER_MESSAGE_TOKEN_EXPIRED`            | `auth.user_message.token_expired`                                |             |
| `AUTH_USER_MESSAGE_TOKEN_INVALID`            | `auth.user_message.token_invalid`                                |             |
| `AUTH_USER_MESSAGE_TOKEN_REQUEST_FAILED`     | `auth.user_message.token_request_failed`                         |             |
| `BATCH_TUPLE_CHUNK_SIZE_EXCEEDED`            | `validation.batch_tuple_chunk_size_exceeded`                     |             |
| `BATCH_TUPLE_CHUNK_SIZE_POSITIVE`            | `validation.batch_tuple_chunk_size_positive`                     |             |
| `CLIENT_ERROR_AUTHENTICATION`                | `exception.client.authentication`                                |             |
| `CLIENT_ERROR_CONFIGURATION`                 | `exception.client.configuration`                                 |             |
| `CLIENT_ERROR_NETWORK`                       | `exception.client.network`                                       |             |
| `CLIENT_ERROR_SERIALIZATION`                 | `exception.client.serialization`                                 |             |
| `CLIENT_ERROR_VALIDATION`                    | `exception.client.validation`                                    |             |
| `CLIENT_URL_REQUIRED`                        | `client.url_required`                                            |             |
| `COLLECTION_INVALID_ITEM_INSTANCE`           | `collection.invalid_item_instance`                               |             |
| `COLLECTION_INVALID_ITEM_TYPE_INTERFACE`     | `collection.invalid_item_type_interface`                         |             |
| `COLLECTION_INVALID_KEY_TYPE`                | `collection.invalid_key_type`                                    |             |
| `COLLECTION_INVALID_POSITION`                | `collection.invalid_position`                                    |             |
| `COLLECTION_INVALID_VALUE_TYPE`              | `collection.invalid_value_type`                                  |             |
| `COLLECTION_KEY_MUST_BE_STRING`              | `collection.key_must_be_string`                                  |             |
| `COLLECTION_UNDEFINED_ITEM_TYPE`             | `collection.undefined_item_type`                                 |             |
| `CONFIG_ERROR_HTTP_CLIENT_MISSING`           | `exception.config.http_client_missing`                           |             |
| `CONFIG_ERROR_HTTP_REQUEST_FACTORY_MISSING`  | `exception.config.http_request_factory_missing`                  |             |
| `CONFIG_ERROR_HTTP_RESPONSE_FACTORY_MISSING` | `exception.config.http_response_factory_missing`                 |             |
| `CONFIG_ERROR_HTTP_STREAM_FACTORY_MISSING`   | `exception.config.http_stream_factory_missing`                   |             |
| `CONFIG_ERROR_INVALID_LANGUAGE`              | `exception.config.invalid_language`                              |             |
| `CONFIG_ERROR_INVALID_RETRY_COUNT`           | `exception.config.invalid_retry_count`                           |             |
| `CONFIG_ERROR_INVALID_URL`                   | `exception.config.invalid_url`                                   |             |
| `CONSISTENCY_HIGHER_CONSISTENCY_DESCRIPTION` | `consistency.higher_consistency.description`                     |             |
| `CONSISTENCY_MINIMIZE_LATENCY_DESCRIPTION`   | `consistency.minimize_latency.description`                       |             |
| `CONSISTENCY_UNSPECIFIED_DESCRIPTION`        | `consistency.unspecified.description`                            |             |
| `DSL_DUPLICATE_CONDITION`                    | `dsl.duplicate_condition`                                        |             |
| `DSL_DUPLICATE_CONDITION_PARAMETER`          | `dsl.duplicate_condition_parameter`                              |             |
| `DSL_DUPLICATE_RELATION`                     | `dsl.duplicate_relation`                                         |             |
| `DSL_DUPLICATE_TYPE`                         | `dsl.duplicate_type`                                             |             |
| `DSL_INPUT_EMPTY`                            | `dsl.input_empty`                                                |             |
| `DSL_INPUT_TOO_LARGE`                        | `dsl.input_too_large`                                            |             |
| `DSL_INVALID_COMPUTED_USERSET`               | `dsl.invalid_computed_userset`                                   |             |
| `DSL_INVALID_COMPUTED_USERSET_RELATION`      | `dsl.invalid_computed_userset_relation`                          |             |
| `DSL_INVALID_CONDITION`                      | `dsl.invalid_condition`                                          |             |
| `DSL_INVALID_CONDITION_PARAMETER`            | `dsl.invalid_condition_parameter`                                |             |
| `DSL_NESTING_TOO_DEEP`                       | `dsl.nesting_too_deep`                                           |             |
| `DSL_PARSE_FAILED`                           | `dsl.parse_failed`                                               |             |
| `DSL_PATTERN_EMPTY`                          | `dsl.pattern_empty`                                              |             |
| `DSL_UNBALANCED_PARENTHESES_CLOSING`         | `dsl.unbalanced_parentheses_closing`                             |             |
| `DSL_UNBALANCED_PARENTHESES_OPENING`         | `dsl.unbalanced_parentheses_opening`                             |             |
| `DSL_UNRECOGNIZED_LINE`                      | `dsl.unrecognized_line`                                          |             |
| `DSL_UNRECOGNIZED_TERM`                      | `dsl.unrecognized_term`                                          |             |
| `HELPER_CLIENT_MISSING`                      | `client.helper_client_missing`                                   |             |
| `INVALID_BATCH_CHECK_EMPTY`                  | `validation.batch_check_empty`                                   |             |
| `INVALID_CORRELATION_ID`                     | `validation.invalid_correlation_id`                              |             |
| `INVALID_CORRELATION_ID_DUPLICATE`           | `validation.duplicate_correlation_id`                            |             |
| `JWT_INVALID_AUDIENCE`                       | `auth.jwt.invalid_audience`                                      |             |
| `JWT_INVALID_FORMAT`                         | `auth.jwt.invalid_format`                                        |             |
| `JWT_INVALID_HEADER`                         | `auth.jwt.invalid_header`                                        |             |
| `JWT_INVALID_ISSUER`                         | `auth.jwt.invalid_issuer`                                        |             |
| `JWT_INVALID_PAYLOAD`                        | `auth.jwt.invalid_payload`                                       |             |
| `JWT_MISSING_REQUIRED_CLAIMS`                | `auth.jwt.missing_required_claims`                               |             |
| `JWT_TOKEN_EXPIRED`                          | `auth.jwt.token_expired`                                         |             |
| `JWT_TOKEN_NOT_YET_VALID`                    | `auth.jwt.token_not_yet_valid`                                   |             |
| `MODEL_CONDITION_PARAMETER_NAME_REQUIRED`    | `model.condition_parameter_name_required`                        |             |
| `MODEL_DUPLICATE_CONDITION`                  | `model.duplicate_condition`                                      |             |
| `MODEL_DUPLICATE_TYPE`                       | `model.duplicate_type`                                           |             |
| `MODEL_INVALID_IDENTIFIER_FORMAT`            | `model.invalid_identifier_format`                                |             |
| `MODEL_INVALID_TUPLE_KEY`                    | `model.invalid_tuple_key`                                        |             |
| `MODEL_LEAF_MISSING_CONTENT`                 | `model.leaf_missing_content`                                     |             |
| `MODEL_NO_MODELS_IN_STORE`                   | `model.no_models_in_store`                                       |             |
| `MODEL_SOURCE_INFO_FILE_EMPTY`               | `model.source_info_file_empty`                                   |             |
| `MODEL_STORE_MISMATCH`                       | `model.store_mismatch`                                           |             |
| `MODEL_TYPE_DEFINITIONS_EMPTY`               | `model.type_definitions_empty`                                   |             |
| `MODEL_TYPED_WILDCARD_TYPE_EMPTY`            | `model.typed_wildcard_type_empty`                                |             |
| `NETWORK_CONTINUATION_TOKEN_REPEATED`        | `network.continuation_token_repeated`                            |             |
| `NETWORK_ERROR`                              | `network.error`                                                  |             |
| `NETWORK_ERROR_CONFLICT`                     | `exception.network.conflict`                                     |             |
| `NETWORK_ERROR_FORBIDDEN`                    | `exception.network.forbidden`                                    |             |
| `NETWORK_ERROR_INVALID`                      | `exception.network.invalid`                                      |             |
| `NETWORK_ERROR_REQUEST`                      | `exception.network.request`                                      |             |
| `NETWORK_ERROR_SERVER`                       | `exception.network.server`                                       |             |
| `NETWORK_ERROR_TIMEOUT`                      | `exception.network.timeout`                                      |             |
| `NETWORK_ERROR_UNAUTHENTICATED`              | `exception.network.unauthenticated`                              |             |
| `NETWORK_ERROR_UNDEFINED_ENDPOINT`           | `exception.network.undefined_endpoint`                           |             |
| `NETWORK_ERROR_UNEXPECTED`                   | `exception.network.unexpected`                                   |             |
| `NETWORK_LISTING_NO_RESULTS`                 | `network.listing_no_results`                                     |             |
| `NETWORK_OPERATION_RESPONSE_TOO_LARGE`       | `network.operation_response_too_large`                           |             |
| `NETWORK_RESPONSE_TOO_LARGE`                 | `network.response_too_large`                                     |             |
| `NETWORK_STREAM_LINE_TOO_LARGE`              | `network.stream_line_too_large`                                  |             |
| `NETWORK_STREAM_NO_RESULTS`                  | `network.stream_no_results`                                      |             |
| `NETWORK_STREAM_STALLED`                     | `network.stream_stalled`                                         |             |
| `NETWORK_UNEXPECTED_STATUS`                  | `network.unexpected_status`                                      |             |
| `NO_LAST_REQUEST_FOUND`                      | `client.no_last_request_found`                                   |             |
| `REQUEST_AUTHZEN_PAGE_LIMIT_INVALID`         | `request.authzen_page_limit_invalid`                             |             |
| `REQUEST_CONTINUATION_TOKEN_EMPTY`           | `request.continuation_token_empty`                               |             |
| `REQUEST_INVALID_ENCODING`                   | `request.invalid_encoding`                                       |             |
| `REQUEST_MODEL_ID_EMPTY`                     | `request.model_id_empty`                                         |             |
| `REQUEST_MODEL_ID_INVALID`                   | `request.model_id_invalid`                                       |             |
| `REQUEST_OBJECT_EMPTY`                       | `request.object_empty`                                           |             |
| `REQUEST_OBJECT_TYPE_EMPTY`                  | `request.object_type_empty`                                      |             |
| `REQUEST_PAGE_SIZE_INVALID`                  | `request.page_size_invalid`                                      |             |
| `REQUEST_RELATION_EMPTY`                     | `request.relation_empty`                                         |             |
| `REQUEST_STORE_ID_EMPTY`                     | `request.store_id_empty`                                         |             |
| `REQUEST_STORE_ID_INVALID`                   | `request.store_id_invalid`                                       |             |
| `REQUEST_STORE_NAME_EMPTY`                   | `request.store_name_empty`                                       |             |
| `REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED`       | `request.transactional_limit_exceeded`                           |             |
| `REQUEST_TYPE_EMPTY`                         | `request.type_empty`                                             |             |
| `REQUEST_USER_EMPTY`                         | `request.user_empty`                                             |             |
| `RESPONSE_UNEXPECTED_TYPE`                   | `response.unexpected_type`                                       |             |
| `RESULT_FAILURE_NO_VALUE`                    | `result.failure_no_value`                                        |             |
| `RESULT_SUCCESS_NO_ERROR`                    | `result.success_no_error`                                        |             |
| `SCHEMA_CLASS_NOT_FOUND`                     | `schema.class_not_found`                                         |             |
| `SCHEMA_ITEM_TYPE_NOT_FOUND`                 | `schema.item_type_not_found`                                     |             |
| `SCHEMA_VALUE_NOT_ACCEPTED`                  | `schema.value_not_accepted`                                      |             |
| `SERIALIZATION_ERROR_COULD_NOT_ADD_ITEMS`    | `exception.serialization.could_not_add_items_to_collection`      |             |
| `SERIALIZATION_ERROR_EMPTY_COLLECTION`       | `exception.serialization.empty_collection`                       |             |
| `SERIALIZATION_ERROR_INVALID_ITEM_TYPE`      | `exception.serialization.invalid_item_type`                      |             |
| `SERIALIZATION_ERROR_MISSING_REQUIRED_PARAM` | `exception.serialization.missing_required_constructor_parameter` |             |
| `SERIALIZATION_ERROR_RESPONSE`               | `exception.serialization.response`                               |             |
| `SERIALIZATION_ERROR_UNDEFINED_ITEM_TYPE`    | `exception.serialization.undefined_item_type`                    |             |
| `SERVICE_AUTHORIZATION_NOT_AVAILABLE`        | `service.authorization_not_available`                            |             |
| `SERVICE_HTTP_NOT_AVAILABLE`                 | `service.http_not_available`                                     |             |
| `SERVICE_SCHEMA_VALIDATOR_NOT_AVAILABLE`     | `service.schema_validator_not_available`                         |             |
| `SERVICE_STORE_REPOSITORY_NOT_AVAILABLE`     | `service.store_repository_not_available`                         |             |
| `SERVICE_TUPLE_FILTER_NOT_AVAILABLE`         | `service.tuple_filter_not_available`                             |             |
| `SERVICE_TUPLE_REPOSITORY_NOT_AVAILABLE`     | `service.tuple_repository_not_available`                         |             |
| `STORE_NAME_REQUIRED`                        | `store.name_required`                                            |             |
| `STORE_NAME_TOO_LONG`                        | `store.name_too_long`                                            |             |
| `STORE_NOT_FOUND`                            | `store.not_found`                                                |             |
| `TRANSLATION_FILE_NOT_FOUND`                 | `translation.file_not_found`                                     |             |
| `TRANSLATION_UNSUPPORTED_FORMAT`             | `translation.unsupported_format`                                 |             |
| `TUPLE_NOT_FOUND`                            | `tuple.not_found`                                                |             |
| `TUPLE_OPERATION_DELETE_DESCRIPTION`         | `tuple_operation.delete.description`                             |             |
| `TUPLE_OPERATION_WRITE_DESCRIPTION`          | `tuple_operation.write.description`                              |             |
| `TUPLE_WRITE_DELETE_CONFLICT`                | `tuple.write_delete_conflict`                                    |             |
| `TUPLE_WRITTEN_TWICE`                        | `tuple.written_twice`                                            |             |
| `YAML_CANNOT_READ_FILE`                      | `yaml.cannot_read_file`                                          |             |
| `YAML_FILE_DOES_NOT_EXIST`                   | `yaml.file_does_not_exist`                                       |             |
| `YAML_INVALID_STRUCTURE`                     | `yaml.invalid_structure`                                         |             |
| `YAML_INVALID_SYNTAX_EMPTY_KEY`              | `yaml.invalid_syntax_empty_key`                                  |             |
| `YAML_INVALID_SYNTAX_MISSING_COLON`          | `yaml.invalid_syntax_missing_colon`                              |             |
| `YAML_INVALID_SYNTAX_MISSING_VALUE`          | `yaml.invalid_syntax_missing_value`                              |             |

## Cases

| Name                                         | Value                                                            | Description |
| -------------------------------------------- | ---------------------------------------------------------------- | ----------- |
| `ASSERTIONS_EMPTY_COLLECTION`                | `assertions.empty_collection`                                    |             |
| `ASSERTIONS_INVALID_TUPLE_KEY`               | `assertions.invalid_tuple_key`                                   |             |
| `ASSERTIONS_NONE_STORED`                     | `assertions.none_stored`                                         |             |
| `ASSERTIONS_RESULT_MISSING`                  | `assertions.result_missing`                                      |             |
| `AUTH_ACCESS_TOKEN_MUST_BE_STRING`           | `auth.access_token_must_be_string`                               |             |
| `AUTH_ERROR_TOKEN_EXPIRED`                   | `exception.auth.token_expired`                                   |             |
| `AUTH_ERROR_TOKEN_INVALID`                   | `exception.auth.token_invalid`                                   |             |
| `AUTH_ERROR_TOKEN_REQUEST_FAILED`            | `exception.auth.token_request_failed`                            |             |
| `AUTH_EXPIRES_IN_MUST_BE_INTEGER`            | `auth.expires_in_must_be_integer`                                |             |
| `AUTH_INVALID_RESPONSE_FORMAT`               | `auth.invalid_response_format`                                   |             |
| `AUTH_MISSING_REQUIRED_FIELDS`               | `auth.missing_required_fields`                                   |             |
| `AUTH_UNSUPPORTED_TOKEN_TYPE`                | `auth.unsupported_token_type`                                    |             |
| `AUTH_USER_MESSAGE_TOKEN_EXPIRED`            | `auth.user_message.token_expired`                                |             |
| `AUTH_USER_MESSAGE_TOKEN_INVALID`            | `auth.user_message.token_invalid`                                |             |
| `AUTH_USER_MESSAGE_TOKEN_REQUEST_FAILED`     | `auth.user_message.token_request_failed`                         |             |
| `BATCH_TUPLE_CHUNK_SIZE_EXCEEDED`            | `validation.batch_tuple_chunk_size_exceeded`                     |             |
| `BATCH_TUPLE_CHUNK_SIZE_POSITIVE`            | `validation.batch_tuple_chunk_size_positive`                     |             |
| `CLIENT_ERROR_AUTHENTICATION`                | `exception.client.authentication`                                |             |
| `CLIENT_ERROR_CONFIGURATION`                 | `exception.client.configuration`                                 |             |
| `CLIENT_ERROR_NETWORK`                       | `exception.client.network`                                       |             |
| `CLIENT_ERROR_SERIALIZATION`                 | `exception.client.serialization`                                 |             |
| `CLIENT_ERROR_VALIDATION`                    | `exception.client.validation`                                    |             |
| `CLIENT_URL_REQUIRED`                        | `client.url_required`                                            |             |
| `COLLECTION_INVALID_ITEM_INSTANCE`           | `collection.invalid_item_instance`                               |             |
| `COLLECTION_INVALID_ITEM_TYPE_INTERFACE`     | `collection.invalid_item_type_interface`                         |             |
| `COLLECTION_INVALID_KEY_TYPE`                | `collection.invalid_key_type`                                    |             |
| `COLLECTION_INVALID_POSITION`                | `collection.invalid_position`                                    |             |
| `COLLECTION_INVALID_VALUE_TYPE`              | `collection.invalid_value_type`                                  |             |
| `COLLECTION_KEY_MUST_BE_STRING`              | `collection.key_must_be_string`                                  |             |
| `COLLECTION_UNDEFINED_ITEM_TYPE`             | `collection.undefined_item_type`                                 |             |
| `CONFIG_ERROR_HTTP_CLIENT_MISSING`           | `exception.config.http_client_missing`                           |             |
| `CONFIG_ERROR_HTTP_REQUEST_FACTORY_MISSING`  | `exception.config.http_request_factory_missing`                  |             |
| `CONFIG_ERROR_HTTP_RESPONSE_FACTORY_MISSING` | `exception.config.http_response_factory_missing`                 |             |
| `CONFIG_ERROR_HTTP_STREAM_FACTORY_MISSING`   | `exception.config.http_stream_factory_missing`                   |             |
| `CONFIG_ERROR_INVALID_LANGUAGE`              | `exception.config.invalid_language`                              |             |
| `CONFIG_ERROR_INVALID_RETRY_COUNT`           | `exception.config.invalid_retry_count`                           |             |
| `CONFIG_ERROR_INVALID_URL`                   | `exception.config.invalid_url`                                   |             |
| `CONSISTENCY_HIGHER_CONSISTENCY_DESCRIPTION` | `consistency.higher_consistency.description`                     |             |
| `CONSISTENCY_MINIMIZE_LATENCY_DESCRIPTION`   | `consistency.minimize_latency.description`                       |             |
| `CONSISTENCY_UNSPECIFIED_DESCRIPTION`        | `consistency.unspecified.description`                            |             |
| `DSL_DUPLICATE_CONDITION`                    | `dsl.duplicate_condition`                                        |             |
| `DSL_DUPLICATE_CONDITION_PARAMETER`          | `dsl.duplicate_condition_parameter`                              |             |
| `DSL_DUPLICATE_RELATION`                     | `dsl.duplicate_relation`                                         |             |
| `DSL_DUPLICATE_TYPE`                         | `dsl.duplicate_type`                                             |             |
| `DSL_INPUT_EMPTY`                            | `dsl.input_empty`                                                |             |
| `DSL_INPUT_TOO_LARGE`                        | `dsl.input_too_large`                                            |             |
| `DSL_INVALID_COMPUTED_USERSET`               | `dsl.invalid_computed_userset`                                   |             |
| `DSL_INVALID_COMPUTED_USERSET_RELATION`      | `dsl.invalid_computed_userset_relation`                          |             |
| `DSL_INVALID_CONDITION`                      | `dsl.invalid_condition`                                          |             |
| `DSL_INVALID_CONDITION_PARAMETER`            | `dsl.invalid_condition_parameter`                                |             |
| `DSL_NESTING_TOO_DEEP`                       | `dsl.nesting_too_deep`                                           |             |
| `DSL_PARSE_FAILED`                           | `dsl.parse_failed`                                               |             |
| `DSL_PATTERN_EMPTY`                          | `dsl.pattern_empty`                                              |             |
| `DSL_UNBALANCED_PARENTHESES_CLOSING`         | `dsl.unbalanced_parentheses_closing`                             |             |
| `DSL_UNBALANCED_PARENTHESES_OPENING`         | `dsl.unbalanced_parentheses_opening`                             |             |
| `DSL_UNRECOGNIZED_LINE`                      | `dsl.unrecognized_line`                                          |             |
| `DSL_UNRECOGNIZED_TERM`                      | `dsl.unrecognized_term`                                          |             |
| `HELPER_CLIENT_MISSING`                      | `client.helper_client_missing`                                   |             |
| `INVALID_BATCH_CHECK_EMPTY`                  | `validation.batch_check_empty`                                   |             |
| `INVALID_CORRELATION_ID`                     | `validation.invalid_correlation_id`                              |             |
| `INVALID_CORRELATION_ID_DUPLICATE`           | `validation.duplicate_correlation_id`                            |             |
| `JWT_INVALID_AUDIENCE`                       | `auth.jwt.invalid_audience`                                      |             |
| `JWT_INVALID_FORMAT`                         | `auth.jwt.invalid_format`                                        |             |
| `JWT_INVALID_HEADER`                         | `auth.jwt.invalid_header`                                        |             |
| `JWT_INVALID_ISSUER`                         | `auth.jwt.invalid_issuer`                                        |             |
| `JWT_INVALID_PAYLOAD`                        | `auth.jwt.invalid_payload`                                       |             |
| `JWT_MISSING_REQUIRED_CLAIMS`                | `auth.jwt.missing_required_claims`                               |             |
| `JWT_TOKEN_EXPIRED`                          | `auth.jwt.token_expired`                                         |             |
| `JWT_TOKEN_NOT_YET_VALID`                    | `auth.jwt.token_not_yet_valid`                                   |             |
| `MODEL_CONDITION_PARAMETER_NAME_REQUIRED`    | `model.condition_parameter_name_required`                        |             |
| `MODEL_DUPLICATE_CONDITION`                  | `model.duplicate_condition`                                      |             |
| `MODEL_DUPLICATE_TYPE`                       | `model.duplicate_type`                                           |             |
| `MODEL_INVALID_IDENTIFIER_FORMAT`            | `model.invalid_identifier_format`                                |             |
| `MODEL_INVALID_TUPLE_KEY`                    | `model.invalid_tuple_key`                                        |             |
| `MODEL_LEAF_MISSING_CONTENT`                 | `model.leaf_missing_content`                                     |             |
| `MODEL_NO_MODELS_IN_STORE`                   | `model.no_models_in_store`                                       |             |
| `MODEL_SOURCE_INFO_FILE_EMPTY`               | `model.source_info_file_empty`                                   |             |
| `MODEL_STORE_MISMATCH`                       | `model.store_mismatch`                                           |             |
| `MODEL_TYPE_DEFINITIONS_EMPTY`               | `model.type_definitions_empty`                                   |             |
| `MODEL_TYPED_WILDCARD_TYPE_EMPTY`            | `model.typed_wildcard_type_empty`                                |             |
| `NETWORK_CONTINUATION_TOKEN_REPEATED`        | `network.continuation_token_repeated`                            |             |
| `NETWORK_ERROR`                              | `network.error`                                                  |             |
| `NETWORK_ERROR_CONFLICT`                     | `exception.network.conflict`                                     |             |
| `NETWORK_ERROR_FORBIDDEN`                    | `exception.network.forbidden`                                    |             |
| `NETWORK_ERROR_INVALID`                      | `exception.network.invalid`                                      |             |
| `NETWORK_ERROR_REQUEST`                      | `exception.network.request`                                      |             |
| `NETWORK_ERROR_SERVER`                       | `exception.network.server`                                       |             |
| `NETWORK_ERROR_TIMEOUT`                      | `exception.network.timeout`                                      |             |
| `NETWORK_ERROR_UNAUTHENTICATED`              | `exception.network.unauthenticated`                              |             |
| `NETWORK_ERROR_UNDEFINED_ENDPOINT`           | `exception.network.undefined_endpoint`                           |             |
| `NETWORK_ERROR_UNEXPECTED`                   | `exception.network.unexpected`                                   |             |
| `NETWORK_LISTING_NO_RESULTS`                 | `network.listing_no_results`                                     |             |
| `NETWORK_OPERATION_RESPONSE_TOO_LARGE`       | `network.operation_response_too_large`                           |             |
| `NETWORK_RESPONSE_TOO_LARGE`                 | `network.response_too_large`                                     |             |
| `NETWORK_STREAM_LINE_TOO_LARGE`              | `network.stream_line_too_large`                                  |             |
| `NETWORK_STREAM_NO_RESULTS`                  | `network.stream_no_results`                                      |             |
| `NETWORK_STREAM_STALLED`                     | `network.stream_stalled`                                         |             |
| `NETWORK_UNEXPECTED_STATUS`                  | `network.unexpected_status`                                      |             |
| `NO_LAST_REQUEST_FOUND`                      | `client.no_last_request_found`                                   |             |
| `REQUEST_AUTHZEN_PAGE_LIMIT_INVALID`         | `request.authzen_page_limit_invalid`                             |             |
| `REQUEST_CONTINUATION_TOKEN_EMPTY`           | `request.continuation_token_empty`                               |             |
| `REQUEST_INVALID_ENCODING`                   | `request.invalid_encoding`                                       |             |
| `REQUEST_MODEL_ID_EMPTY`                     | `request.model_id_empty`                                         |             |
| `REQUEST_MODEL_ID_INVALID`                   | `request.model_id_invalid`                                       |             |
| `REQUEST_OBJECT_EMPTY`                       | `request.object_empty`                                           |             |
| `REQUEST_OBJECT_TYPE_EMPTY`                  | `request.object_type_empty`                                      |             |
| `REQUEST_PAGE_SIZE_INVALID`                  | `request.page_size_invalid`                                      |             |
| `REQUEST_RELATION_EMPTY`                     | `request.relation_empty`                                         |             |
| `REQUEST_STORE_ID_EMPTY`                     | `request.store_id_empty`                                         |             |
| `REQUEST_STORE_ID_INVALID`                   | `request.store_id_invalid`                                       |             |
| `REQUEST_STORE_NAME_EMPTY`                   | `request.store_name_empty`                                       |             |
| `REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED`       | `request.transactional_limit_exceeded`                           |             |
| `REQUEST_TYPE_EMPTY`                         | `request.type_empty`                                             |             |
| `REQUEST_USER_EMPTY`                         | `request.user_empty`                                             |             |
| `RESPONSE_UNEXPECTED_TYPE`                   | `response.unexpected_type`                                       |             |
| `RESULT_FAILURE_NO_VALUE`                    | `result.failure_no_value`                                        |             |
| `RESULT_SUCCESS_NO_ERROR`                    | `result.success_no_error`                                        |             |
| `SCHEMA_CLASS_NOT_FOUND`                     | `schema.class_not_found`                                         |             |
| `SCHEMA_ITEM_TYPE_NOT_FOUND`                 | `schema.item_type_not_found`                                     |             |
| `SCHEMA_VALUE_NOT_ACCEPTED`                  | `schema.value_not_accepted`                                      |             |
| `SERIALIZATION_ERROR_COULD_NOT_ADD_ITEMS`    | `exception.serialization.could_not_add_items_to_collection`      |             |
| `SERIALIZATION_ERROR_EMPTY_COLLECTION`       | `exception.serialization.empty_collection`                       |             |
| `SERIALIZATION_ERROR_INVALID_ITEM_TYPE`      | `exception.serialization.invalid_item_type`                      |             |
| `SERIALIZATION_ERROR_MISSING_REQUIRED_PARAM` | `exception.serialization.missing_required_constructor_parameter` |             |
| `SERIALIZATION_ERROR_RESPONSE`               | `exception.serialization.response`                               |             |
| `SERIALIZATION_ERROR_UNDEFINED_ITEM_TYPE`    | `exception.serialization.undefined_item_type`                    |             |
| `SERVICE_AUTHORIZATION_NOT_AVAILABLE`        | `service.authorization_not_available`                            |             |
| `SERVICE_HTTP_NOT_AVAILABLE`                 | `service.http_not_available`                                     |             |
| `SERVICE_SCHEMA_VALIDATOR_NOT_AVAILABLE`     | `service.schema_validator_not_available`                         |             |
| `SERVICE_STORE_REPOSITORY_NOT_AVAILABLE`     | `service.store_repository_not_available`                         |             |
| `SERVICE_TUPLE_FILTER_NOT_AVAILABLE`         | `service.tuple_filter_not_available`                             |             |
| `SERVICE_TUPLE_REPOSITORY_NOT_AVAILABLE`     | `service.tuple_repository_not_available`                         |             |
| `STORE_NAME_REQUIRED`                        | `store.name_required`                                            |             |
| `STORE_NAME_TOO_LONG`                        | `store.name_too_long`                                            |             |
| `STORE_NOT_FOUND`                            | `store.not_found`                                                |             |
| `TRANSLATION_FILE_NOT_FOUND`                 | `translation.file_not_found`                                     |             |
| `TRANSLATION_UNSUPPORTED_FORMAT`             | `translation.unsupported_format`                                 |             |
| `TUPLE_NOT_FOUND`                            | `tuple.not_found`                                                |             |
| `TUPLE_OPERATION_DELETE_DESCRIPTION`         | `tuple_operation.delete.description`                             |             |
| `TUPLE_OPERATION_WRITE_DESCRIPTION`          | `tuple_operation.write.description`                              |             |
| `TUPLE_WRITE_DELETE_CONFLICT`                | `tuple.write_delete_conflict`                                    |             |
| `TUPLE_WRITTEN_TWICE`                        | `tuple.written_twice`                                            |             |
| `YAML_CANNOT_READ_FILE`                      | `yaml.cannot_read_file`                                          |             |
| `YAML_FILE_DOES_NOT_EXIST`                   | `yaml.file_does_not_exist`                                       |             |
| `YAML_INVALID_STRUCTURE`                     | `yaml.invalid_structure`                                         |             |
| `YAML_INVALID_SYNTAX_EMPTY_KEY`              | `yaml.invalid_syntax_empty_key`                                  |             |
| `YAML_INVALID_SYNTAX_MISSING_COLON`          | `yaml.invalid_syntax_missing_colon`                              |             |
| `YAML_INVALID_SYNTAX_MISSING_VALUE`          | `yaml.invalid_syntax_missing_value`                              |             |

## Translation Tables

The following tables show all available translations for each message key used throughout the OpenFGA PHP SDK.

### `assertions.empty_collection`

| Locale                 | Translation                                           |
| ---------------------- | ----------------------------------------------------- |
| German                 | Assertion-Sammlung darf nicht leer sein               |
| English                | Assertions collection cannot be empty                 |
| Spanish                | La colección de aserciones no puede estar vacía       |
| French                 | La collection d&#039;assertions ne peut pas être vide |
| Italian                | La collezione di asserzioni non può essere vuota      |
| Japanese               | アサーションコレクションを空にすることはできません    |
| Korean                 | 어설션 컬렉션은 비어있을 수 없습니다                  |
| Dutch                  | Assertieverzameling kan niet leeg zijn                |
| Portuguese (Brazilian) | Coleção de assertions não pode estar vazia            |
| Russian                | Коллекция утверждений не может быть пустой            |
| Swedish                | Påståendesamling kan inte vara tom                    |
| Turkish                | Onaylama koleksiyonu boş olamaz                       |
| Ukrainian              | Колекція тверджень не може бути порожньою             |
| Chinese (Simplified)   | 断言集合不能为空                                      |

### `assertions.invalid_tuple_key`

| Locale                 | Translation                                                                                          |
| ---------------------- | ---------------------------------------------------------------------------------------------------- |
| German                 | Assertion enthält ungültigen Tupel-Schlüssel: Benutzer, Relation und Objekt sind erforderlich        |
| English                | Assertion contains invalid tuple key: user, relation, and object are required                        |
| Spanish                | La aserción contiene una clave de tupla inválida: se requieren usuario, relación y objeto            |
| French                 | L&#039;assertion contient une clé de tuple invalide : utilisateur, relation et objet sont requis     |
| Italian                | L&#039;asserzione contiene una chiave tupla non valida: utente, relazione e oggetto sono obbligatori |
| Japanese               | アサーションに無効なタプルキーが含まれています: ユーザー、関係、オブジェクトが必須です               |
| Korean                 | 어설션에 잘못된 튜플 키가 포함되어 있습니다: 사용자, 관계, 객체가 필요합니다                         |
| Dutch                  | Assertie bevat ongeldige tuple-sleutel: gebruiker, relatie en object zijn vereist                    |
| Portuguese (Brazilian) | Assertion contém chave de tupla inválida: usuário, relação e objeto são obrigatórios                 |
| Russian                | Утверждение содержит недопустимый ключ кортежа: требуются пользователь, отношение и объект           |
| Swedish                | Påstående innehåller ogiltig tupel-nyckel: användare, relation och objekt krävs                      |
| Turkish                | Onaylama geçersiz tuple anahtarı içeriyor: kullanıcı, ilişki ve nesne gerekli                        |
| Ukrainian              | Твердження містить недійсний ключ кортежу: потрібні користувач, відношення та об&#039;єкт            |
| Chinese (Simplified)   | 断言包含无效的元组键：用户、关系和对象是必需的                                                       |

### `assertions.none_stored`

| Locale                 | Translation                                                                                                                                                     |
| ---------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| German                 | Autorisierungsmodell %model_id% hat keine gespeicherten Assertions; schreiben Sie welche mit writeAssertions() oder übergeben Sie die auszuführenden Assertions |
| English                | Authorization model %model_id% has no stored assertions; write some with writeAssertions() or pass the assertions to run                                        |
| Spanish                | El modelo de autorización %model_id% no tiene aserciones almacenadas; escriba algunas con writeAssertions() o pase las aserciones que quiere ejecutar           |
| French                 | Le modèle d&#039;autorisation %model_id% n&#039;a aucune assertion enregistrée ; écrivez-en avec writeAssertions() ou transmettez les assertions à exécuter     |
| Italian                | Il modello di autorizzazione %model_id% non ha asserzioni memorizzate; scrivine alcune con writeAssertions() o passa le asserzioni da eseguire                  |
| Japanese               | 認可モデル%model_id%には保存されたアサーションがありません。writeAssertions()で書き込むか、実行するアサーションを渡してください                                 |
| Korean                 | 인증 모델 %model_id%에 저장된 어설션이 없습니다. writeAssertions()로 작성하거나 실행할 어설션을 전달하세요                                                      |
| Dutch                  | Autorisatiemodel %model_id% heeft geen opgeslagen asserties; schrijf er enkele met writeAssertions() of geef de uit te voeren asserties mee                     |
| Portuguese (Brazilian) | O modelo de autorização %model_id% não tem assertions armazenadas; escreva algumas com writeAssertions() ou passe as assertions a executar                      |
| Russian                | У модели авторизации %model_id% нет сохранённых утверждений; запишите их с помощью writeAssertions() или передайте утверждения для запуска                      |
| Swedish                | Auktorisationsmodell %model_id% har inga lagrade påståenden; skriv några med writeAssertions() eller skicka med påståendena som ska köras                       |
| Turkish                | Yetkilendirme modeli %model_id% için kayıtlı onaylama yok; writeAssertions() ile onaylama yazın veya çalıştırılacak onaylamaları iletin                         |
| Ukrainian              | Модель авторизації %model_id% не має збережених тверджень; запишіть їх за допомогою writeAssertions() або передайте твердження для запуску                      |
| Chinese (Simplified)   | 授权模型%model_id%没有已存储的断言；请使用 writeAssertions() 写入断言，或传入要运行的断言                                                                       |

### `assertions.result_missing`

| Locale                 | Translation                                                       |
| ---------------------- | ----------------------------------------------------------------- |
| German                 | Der Server hat für diese Assertion kein Ergebnis zurückgegeben    |
| English                | The server returned no result for this assertion                  |
| Spanish                | El servidor no devolvió ningún resultado para esta aserción       |
| French                 | Le serveur n&#039;a renvoyé aucun résultat pour cette assertion   |
| Italian                | Il server non ha restituito alcun risultato per questa asserzione |
| Japanese               | サーバーはこのアサーションの結果を返しませんでした                |
| Korean                 | 서버가 이 어설션에 대한 결과를 반환하지 않았습니다                |
| Dutch                  | De server heeft geen resultaat voor deze assertie geretourneerd   |
| Portuguese (Brazilian) | O servidor não retornou nenhum resultado para esta assertion      |
| Russian                | Сервер не вернул результат для этого утверждения                  |
| Swedish                | Servern returnerade inget resultat för detta påstående            |
| Turkish                | Sunucu bu onaylama için sonuç döndürmedi                          |
| Ukrainian              | Сервер не повернув результат для цього твердження                 |
| Chinese (Simplified)   | 服务器未返回此断言的结果                                          |

### `auth.access_token_must_be_string`

| Locale                 | Translation                              |
| ---------------------- | ---------------------------------------- |
| German                 | access_token muss eine Zeichenkette sein |
| English                | access_token must be a string            |
| Spanish                | access_token debe ser una cadena         |
| French                 | access_token doit être une chaîne        |
| Italian                | access_token deve essere una stringa     |
| Japanese               | access_tokenは文字列である必要があります |
| Korean                 | access_token은 문자열이어야 합니다       |
| Dutch                  | access_token moet een string zijn        |
| Portuguese (Brazilian) | access_token deve ser uma string         |
| Russian                | access_token должен быть строкой         |
| Swedish                | access_token måste vara en sträng        |
| Turkish                | access_token bir dize olmalıdır          |
| Ukrainian              | access_token має бути рядком             |
| Chinese (Simplified)   | access_token必须是字符串                 |

### `exception.auth.token_expired`

| Locale                 | Translation                               |
| ---------------------- | ----------------------------------------- |
| German                 | Authentifizierungstoken ist abgelaufen    |
| English                | Authentication token has expired          |
| Spanish                | El token de autenticación ha expirado     |
| French                 | Le jeton d&#039;authentification a expiré |
| Italian                | Il token di autenticazione è scaduto      |
| Japanese               | 認証トークンの有効期限が切れました        |
| Korean                 | 인증 토큰이 만료되었습니다                |
| Dutch                  | Authenticatietoken is verlopen            |
| Portuguese (Brazilian) | Token de autenticação expirou             |
| Russian                | Токен аутентификации истек                |
| Swedish                | Autentiseringstoken har gått ut           |
| Turkish                | Kimlik doğrulama tokeni süresi doldu      |
| Ukrainian              | Токен автентифікації закінчився           |
| Chinese (Simplified)   | 身份验证令牌已过期                        |

### `exception.auth.token_invalid`

| Locale                 | Translation                                   |
| ---------------------- | --------------------------------------------- |
| German                 | Authentifizierungstoken ist ungültig          |
| English                | Authentication token is invalid               |
| Spanish                | El token de autenticación es inválido         |
| French                 | Le jeton d&#039;authentification est invalide |
| Italian                | Il token di autenticazione non è valido       |
| Japanese               | 認証トークンが無効です                        |
| Korean                 | 인증 토큰이 잘못되었습니다                    |
| Dutch                  | Authenticatietoken is ongeldig                |
| Portuguese (Brazilian) | Token de autenticação é inválido              |
| Russian                | Токен аутентификации недействителен           |
| Swedish                | Autentiseringstoken är ogiltig                |
| Turkish                | Kimlik doğrulama tokeni geçersiz              |
| Ukrainian              | Токен автентифікації недійсний                |
| Chinese (Simplified)   | 身份验证令牌无效                              |

### `exception.auth.token_request_failed`

| Locale                 | Translation                                                |
| ---------------------- | ---------------------------------------------------------- |
| German                 | Zugriffstoken konnte nicht abgerufen werden: %reason%      |
| English                | Could not obtain an access token: %reason%                 |
| Spanish                | No se pudo obtener un token de acceso: %reason%            |
| French                 | Impossible d&#039;obtenir un jeton d&#039;accès : %reason% |
| Italian                | Impossibile ottenere un token di accesso: %reason%         |
| Japanese               | アクセストークンを取得できませんでした: %reason%           |
| Korean                 | 액세스 토큰을 가져올 수 없습니다: %reason%                 |
| Dutch                  | Kan geen toegangstoken verkrijgen: %reason%                |
| Portuguese (Brazilian) | Não foi possível obter um token de acesso: %reason%        |
| Russian                | Не удалось получить токен доступа: %reason%                |
| Swedish                | Det gick inte att hämta en åtkomsttoken: %reason%          |
| Turkish                | Erişim tokeni alınamadı: %reason%                          |
| Ukrainian              | Не вдалося отримати токен доступу: %reason%                |
| Chinese (Simplified)   | 无法获取访问令牌：%reason%                                 |

### `auth.expires_in_must_be_integer`

| Locale                 | Translation                             |
| ---------------------- | --------------------------------------- |
| German                 | expires_in muss eine Ganzzahl sein      |
| English                | expires_in must be an integer           |
| Spanish                | expires_in debe ser un entero           |
| French                 | expires_in doit être un entier          |
| Italian                | expires_in deve essere un numero intero |
| Japanese               | expires_inは整数である必要があります    |
| Korean                 | expires_in은 정수여야 합니다            |
| Dutch                  | expires_in moet een geheel getal zijn   |
| Portuguese (Brazilian) | expires_in deve ser um inteiro          |
| Russian                | expires_in должен быть целым числом     |
| Swedish                | expires_in måste vara ett heltal        |
| Turkish                | expires_in bir tamsayı olmalıdır        |
| Ukrainian              | expires_in має бути цілим числом        |
| Chinese (Simplified)   | expires_in必须是整数                    |

### `auth.invalid_response_format`

| Locale                 | Translation                    |
| ---------------------- | ------------------------------ |
| German                 | Ungültiges Antwortformat       |
| English                | Invalid response format        |
| Spanish                | Formato de respuesta inválido  |
| French                 | Format de réponse invalide     |
| Italian                | Formato di risposta non valido |
| Japanese               | 無効なレスポンス形式です       |
| Korean                 | 잘못된 응답 형식               |
| Dutch                  | Ongeldig responsformaat        |
| Portuguese (Brazilian) | Formato de resposta inválido   |
| Russian                | Недопустимый формат ответа     |
| Swedish                | Ogiltigt svarsformat           |
| Turkish                | Geçersiz yanıt formatı         |
| Ukrainian              | Недійсний формат відповіді     |
| Chinese (Simplified)   | 无效的响应格式                 |

### `auth.missing_required_fields`

| Locale                 | Translation                                   |
| ---------------------- | --------------------------------------------- |
| German                 | Erforderliche Felder in der Antwort fehlen    |
| English                | Missing required fields in response           |
| Spanish                | Faltan campos requeridos en la respuesta      |
| French                 | Champs obligatoires manquants dans la réponse |
| Italian                | Campi obbligatori mancanti nella risposta     |
| Japanese               | レスポンスに必須フィールドがありません        |
| Korean                 | 응답에 필수 필드가 누락되었습니다             |
| Dutch                  | Ontbrekende vereiste velden in respons        |
| Portuguese (Brazilian) | Campos obrigatórios faltando na resposta      |
| Russian                | Отсутствуют обязательные поля в ответе        |
| Swedish                | Saknade obligatoriska fält i svar             |
| Turkish                | Yanıtta gerekli alanlar eksik                 |
| Ukrainian              | Відсутні обов&#039;язкові поля у відповіді    |
| Chinese (Simplified)   | 响应中缺少必需字段                            |

### `auth.unsupported_token_type`

| Locale                 | Translation                                            |
| ---------------------- | ------------------------------------------------------ |
| German                 | token_type muss Bearer sein, nicht %type%              |
| English                | token_type must be Bearer, not %type%                  |
| Spanish                | token_type debe ser Bearer, no %type%                  |
| French                 | token_type doit être Bearer, et non %type%             |
| Italian                | token_type deve essere Bearer, non %type%              |
| Japanese               | token_typeはBearerである必要がありますが、%type%でした |
| Korean                 | token_type은 %type%이(가) 아니라 Bearer여야 합니다     |
| Dutch                  | token_type moet Bearer zijn, niet %type%               |
| Portuguese (Brazilian) | token_type deve ser Bearer, não %type%                 |
| Russian                | token_type должен быть Bearer, а не %type%             |
| Swedish                | token_type måste vara Bearer, inte %type%              |
| Turkish                | token_type Bearer olmalıdır, %type% değil              |
| Ukrainian              | token_type має бути Bearer, а не %type%                |
| Chinese (Simplified)   | token_type必须是Bearer，而不是%type%                   |

### `auth.user_message.token_expired`

| Locale                 | Translation                                                    |
| ---------------------- | -------------------------------------------------------------- |
| German                 | Ihre Sitzung ist abgelaufen. Bitte melden Sie sich erneut an.  |
| English                | Your session has expired. Please sign in again.                |
| Spanish                | Su sesión ha expirado. Por favor, inicie sesión nuevamente.    |
| French                 | Votre session a expiré. Veuillez vous reconnecter.             |
| Italian                | La tua sessione è scaduta. Per favore, accedi di nuovo.        |
| Japanese               | セッションの有効期限が切れました。再度サインインしてください。 |
| Korean                 | 세션이 만료되었습니다. 다시 로그인해 주세요.                   |
| Dutch                  | Uw sessie is verlopen. Log opnieuw in.                         |
| Portuguese (Brazilian) | Sua sessão expirou. Por favor, faça login novamente.           |
| Russian                | Ваша сессия истекла. Пожалуйста, войдите снова.                |
| Swedish                | Din session har gått ut. Vänligen logga in igen.               |
| Turkish                | Oturumunuzun süresi doldu. Lütfen tekrar giriş yapın.          |
| Ukrainian              | Ваша сесія закінчилася. Будь ласка, увійдіть знову.            |
| Chinese (Simplified)   | 您的会话已过期，请重新登录。                                   |

### `auth.user_message.token_invalid`

| Locale                 | Translation                                               |
| ---------------------- | --------------------------------------------------------- |
| German                 | Ungültige Authentifizierungsdaten bereitgestellt.         |
| English                | Invalid authentication credentials provided.              |
| Spanish                | Credenciales de autenticación inválidas proporcionadas.   |
| French                 | Identifiants d&#039;authentification invalides fournis.   |
| Italian                | Credenziali di autenticazione non valide fornite.         |
| Japanese               | 無効な認証資格情報が提供されました。                      |
| Korean                 | 잘못된 인증 자격 증명이 제공되었습니다.                   |
| Dutch                  | Ongeldige authenticatiegegevens verstrekt.                |
| Portuguese (Brazilian) | Credenciais de autenticação inválidas fornecidas.         |
| Russian                | Предоставлены недопустимые учетные данные аутентификации. |
| Swedish                | Ogiltiga autentiseringsuppgifter tillhandahållna.         |
| Turkish                | Geçersiz kimlik doğrulama bilgileri sağlandı.             |
| Ukrainian              | Надано недійсні облікові дані автентифікації.             |
| Chinese (Simplified)   | 提供的身份验证凭据无效。                                  |

### `auth.user_message.token_request_failed`

| Locale                 | Translation                                                                         |
| ---------------------- | ----------------------------------------------------------------------------------- |
| German                 | Die Authentifizierung ist derzeit nicht verfügbar. Bitte versuchen Sie es erneut.   |
| English                | Authentication is unavailable right now. Please try again.                          |
| Spanish                | La autenticación no está disponible en este momento. Por favor, inténtelo de nuevo. |
| French                 | L&#039;authentification est indisponible pour le moment. Veuillez réessayer.        |
| Italian                | Autenticazione non disponibile al momento. Riprova.                                 |
| Japanese               | 現在、認証を利用できません。もう一度お試しください。                                |
| Korean                 | 현재 인증을 사용할 수 없습니다. 다시 시도해 주세요.                                 |
| Dutch                  | Authenticatie is momenteel niet beschikbaar. Probeer het opnieuw.                   |
| Portuguese (Brazilian) | A autenticação está indisponível no momento. Por favor, tente novamente.            |
| Russian                | Аутентификация сейчас недоступна. Пожалуйста, повторите попытку.                    |
| Swedish                | Autentisering är inte tillgänglig just nu. Försök igen.                             |
| Turkish                | Kimlik doğrulama şu anda kullanılamıyor. Lütfen tekrar deneyin.                     |
| Ukrainian              | Автентифікація зараз недоступна. Будь ласка, спробуйте ще раз.                      |
| Chinese (Simplified)   | 身份验证暂时不可用，请重试。                                                        |

### `validation.batch_tuple_chunk_size_exceeded`

| Locale                 | Translation                                         |
| ---------------------- | --------------------------------------------------- |
| German                 | Chunk-Größe darf %max_size% nicht überschreiten     |
| English                | Chunk size cannot exceed %max_size%                 |
| Spanish                | El tamaño del fragmento no puede exceder %max_size% |
| French                 | La taille du bloc ne peut pas dépasser %max_size%   |
| Italian                | La dimensione del chunk non può superare %max_size% |
| Japanese               | チャンクサイズは%max_size%を超えることはできません  |
| Korean                 | 청크 크기는 %max_size%를 초과할 수 없습니다         |
| Dutch                  | Chunkgrootte kan %max_size% niet overschrijden      |
| Portuguese (Brazilian) | Tamanho do chunk não pode exceder %max_size%        |
| Russian                | Размер блока не может превышать %max_size%          |
| Swedish                | Chunkstorlek kan inte överstiga %max_size%          |
| Turkish                | Parça boyutu %max_size% değerini aşamaz             |
| Ukrainian              | Розмір блоку не може перевищувати %max_size%        |
| Chinese (Simplified)   | 块大小不能超过%max_size%                            |

### `validation.batch_tuple_chunk_size_positive`

| Locale                 | Translation                                                   |
| ---------------------- | ------------------------------------------------------------- |
| German                 | Chunk-Größe muss eine positive Ganzzahl sein                  |
| English                | Chunk size must be a positive integer                         |
| Spanish                | El tamaño del fragmento debe ser un entero positivo           |
| French                 | La taille du bloc doit être un entier positif                 |
| Italian                | La dimensione del chunk deve essere un numero intero positivo |
| Japanese               | チャンクサイズは正の整数である必要があります                  |
| Korean                 | 청크 크기는 양의 정수여야 합니다                              |
| Dutch                  | Chunkgrootte moet een positief geheel getal zijn              |
| Portuguese (Brazilian) | Tamanho do chunk deve ser um inteiro positivo                 |
| Russian                | Размер блока должен быть положительным целым числом           |
| Swedish                | Chunkstorlek måste vara ett positivt heltal                   |
| Turkish                | Parça boyutu pozitif bir tamsayı olmalıdır                    |
| Ukrainian              | Розмір блоку має бути додатним цілим числом                   |
| Chinese (Simplified)   | 块大小必须是正整数                                            |

### `exception.client.authentication`

| Locale                 | Translation                                 |
| ---------------------- | ------------------------------------------- |
| German                 | Authentifizierungsfehler aufgetreten        |
| English                | Authentication error occurred               |
| Spanish                | Error de autenticación                      |
| French                 | Erreur d&#039;authentification survenue     |
| Italian                | Si è verificato un errore di autenticazione |
| Japanese               | 認証エラーが発生しました                    |
| Korean                 | 인증 오류가 발생했습니다                    |
| Dutch                  | Authenticatiefout opgetreden                |
| Portuguese (Brazilian) | Erro de autenticação ocorreu                |
| Russian                | Произошла ошибка аутентификации             |
| Swedish                | Autentiseringsfel inträffade                |
| Turkish                | Kimlik doğrulama hatası oluştu              |
| Ukrainian              | Сталася помилка автентифікації              |
| Chinese (Simplified)   | 发生身份验证错误                            |

### `exception.client.configuration`

| Locale                 | Translation                       |
| ---------------------- | --------------------------------- |
| German                 | Konfigurationsfehler erkannt      |
| English                | Configuration error detected      |
| Spanish                | Error de configuración detectado  |
| French                 | Erreur de configuration détectée  |
| Italian                | Rilevato errore di configurazione |
| Japanese               | 設定エラーが検出されました        |
| Korean                 | 구성 오류가 감지되었습니다        |
| Dutch                  | Configuratiefout gedetecteerd     |
| Portuguese (Brazilian) | Erro de configuração detectado    |
| Russian                | Обнаружена ошибка конфигурации    |
| Swedish                | Konfigurationsfel upptäckt        |
| Turkish                | Yapılandırma hatası tespit edildi |
| Ukrainian              | Виявлено помилку конфігурації     |
| Chinese (Simplified)   | 检测到配置错误                    |

### `exception.client.network`

| Locale                 | Translation                       |
| ---------------------- | --------------------------------- |
| German                 | Netzwerkkommunikationsfehler      |
| English                | Network communication error       |
| Spanish                | Error de comunicación de red      |
| French                 | Erreur de communication réseau    |
| Italian                | Errore di comunicazione di rete   |
| Japanese               | ネットワーク通信エラー            |
| Korean                 | 네트워크 통신 오류                |
| Dutch                  | Netwerkcommunicatiefout           |
| Portuguese (Brazilian) | Erro de comunicação de rede       |
| Russian                | Ошибка сетевого соединения        |
| Swedish                | Nätverkskommunikationsfel         |
| Turkish                | Ağ iletişim hatası                |
| Ukrainian              | Помилка мережевого з&#039;єднання |
| Chinese (Simplified)   | 网络通信错误                      |

### `exception.client.serialization`

| Locale                 | Translation                         |
| ---------------------- | ----------------------------------- |
| German                 | Datenserialisierungsfehler          |
| English                | Data serialization error            |
| Spanish                | Error de serialización de datos     |
| French                 | Erreur de sérialisation des données |
| Italian                | Errore di serializzazione dati      |
| Japanese               | データシリアライゼーションエラー    |
| Korean                 | 데이터 직렬화 오류                  |
| Dutch                  | Data serialisatiefout               |
| Portuguese (Brazilian) | Erro de serialização de dados       |
| Russian                | Ошибка сериализации данных          |
| Swedish                | Dataserialiseringsfel               |
| Turkish                | Veri serileştirme hatası            |
| Ukrainian              | Помилка серіалізації даних          |
| Chinese (Simplified)   | 数据序列化错误                      |

### `exception.client.validation`

| Locale                 | Translation                          |
| ---------------------- | ------------------------------------ |
| German                 | Anfragvalidierung fehlgeschlagen     |
| English                | Request validation failed            |
| Spanish                | La validación de la solicitud falló  |
| French                 | Échec de la validation de la requête |
| Italian                | Validazione della richiesta fallita  |
| Japanese               | リクエストの検証に失敗しました       |
| Korean                 | 요청 검증에 실패했습니다             |
| Dutch                  | Verzoekvalidatie mislukt             |
| Portuguese (Brazilian) | Validação de requisição falhou       |
| Russian                | Проверка запроса не удалась          |
| Swedish                | Begäranvalidering misslyckades       |
| Turkish                | İstek doğrulaması başarısız          |
| Ukrainian              | Перевірка запиту не вдалася          |
| Chinese (Simplified)   | 请求验证失败                         |

### `client.url_required`

| Locale                 | Translation                                                                                                  |
| ---------------------- | ------------------------------------------------------------------------------------------------------------ |
| German                 | URL ist erforderlich. Übergeben Sie die URL Ihres OpenFGA-Servers, zum Beispiel http://localhost:8080.       |
| English                | URL is required. Pass the URL of your OpenFGA server, for example http://localhost:8080.                     |
| Spanish                | La URL es obligatoria. Pase la URL de su servidor OpenFGA, por ejemplo http://localhost:8080.                |
| French                 | L&#039;URL est obligatoire. Indiquez l&#039;URL de votre serveur OpenFGA, par exemple http://localhost:8080. |
| Italian                | L&#039;URL è obbligatorio. Passa l&#039;URL del tuo server OpenFGA, ad esempio http://localhost:8080.        |
| Japanese               | URLは必須です。OpenFGAサーバーのURLを指定してください。例: http://localhost:8080                             |
| Korean                 | URL은 필수입니다. OpenFGA 서버의 URL을 전달하세요. 예: http://localhost:8080                                 |
| Dutch                  | URL is verplicht. Geef de URL van je OpenFGA-server op, bijvoorbeeld http://localhost:8080.                  |
| Portuguese (Brazilian) | A URL é obrigatória. Informe a URL do seu servidor OpenFGA, por exemplo http://localhost:8080.               |
| Russian                | URL обязателен. Укажите URL вашего сервера OpenFGA, например http://localhost:8080.                          |
| Swedish                | URL krävs. Ange URL:en till din OpenFGA-server, till exempel http://localhost:8080.                          |
| Turkish                | URL gereklidir. OpenFGA sunucunuzun URL adresini iletin, örneğin http://localhost:8080.                      |
| Ukrainian              | Потрібно вказати URL. Передайте URL вашого сервера OpenFGA, наприклад http://localhost:8080.                 |
| Chinese (Simplified)   | 必须提供 URL。请传入 OpenFGA 服务器的 URL，例如 http://localhost:8080。                                      |

### `collection.invalid_item_instance`

| Locale                 | Translation                                                     |
| ---------------------- | --------------------------------------------------------------- |
| German                 | Erwartete Instanz von %expected%, %given% gegeben               |
| English                | Expected instance of %expected%, %given% given                  |
| Spanish                | Se esperaba una instancia de %expected%, se proporcionó %given% |
| French                 | Instance attendue de %expected%, %given% donné                  |
| Italian                | Attesa istanza di %expected%, fornito %given%                   |
| Japanese               | %expected%のインスタンスが期待されます。%given%が提供されました |
| Korean                 | %expected%의 인스턴스가 예상됩니다. %given%이 제공되었습니다    |
| Dutch                  | Verwacht instantie van %expected%, %given% gegeven              |
| Portuguese (Brazilian) | Esperada instância de %expected%, %given% fornecido             |
| Russian                | Ожидается экземпляр %expected%, предоставлено %given%           |
| Swedish                | Förväntad instans av %expected%, %given% given                  |
| Turkish                | %expected% örneği bekleniyor, %given% verildi                   |
| Ukrainian              | Очікується екземпляр %expected%, надано %given%                 |
| Chinese (Simplified)   | 期望%expected%的实例，提供了%given%                             |

### `collection.invalid_item_type_interface`

| Locale                 | Translation                                                                        |
| ---------------------- | ---------------------------------------------------------------------------------- |
| German                 | Erwarteter Elementtyp sollte %interface% implementieren, %given% gegeben           |
| English                | Expected item type to implement %interface%, %given% given                         |
| Spanish                | Se esperaba que el tipo de elemento implemente %interface%, se proporcionó %given% |
| French                 | Type d&#039;élément attendu pour implémenter %interface%, %given% donné            |
| Italian                | Il tipo di elemento dovrebbe implementare %interface%, fornito %given%             |
| Japanese               | アイテムタイプは%interface%を実装する必要があります。%given%が提供されました       |
| Korean                 | 항목 타입이 %interface%를 구현해야 합니다. %given%이 제공되었습니다                |
| Dutch                  | Verwacht itemtype om %interface% te implementeren, %given% gegeven                 |
| Portuguese (Brazilian) | Esperado tipo de item para implementar %interface%, %given% fornecido              |
| Russian                | Ожидается, что тип элемента реализует %interface%, предоставлено %given%           |
| Swedish                | Förväntad objekttyp att implementera %interface%, %given% given                    |
| Turkish                | Öğe türünün %interface% uygulaması bekleniyor, %given% verildi                     |
| Ukrainian              | Очікується, що тип елемента реалізує %interface%, надано %given%                   |
| Chinese (Simplified)   | 期望项目类型实现%interface%，提供了%given%                                         |

### `collection.invalid_key_type`

| Locale                 | Translation                                                           |
| ---------------------- | --------------------------------------------------------------------- |
| German                 | Ungültiger Schlüsseltyp; Zeichenkette erwartet, %given% gegeben.      |
| English                | Invalid key type; expected string, %given% given.                     |
| Spanish                | Tipo de clave inválido; se esperaba cadena, se proporcionó %given%.   |
| French                 | Type de clé invalide ; chaîne attendue, %given% donné.                |
| Italian                | Tipo di chiave non valido; attesa stringa, fornito %given%.           |
| Japanese               | 無効なキータイプです。文字列が期待されます。%given%が提供されました。 |
| Korean                 | 잘못된 키 타입; 문자열이 예상됩니다. %given%이 제공되었습니다.        |
| Dutch                  | Ongeldig sleuteltype; verwacht string, %given% gegeven.               |
| Portuguese (Brazilian) | Tipo de chave inválido; esperada string, %given% fornecido.           |
| Russian                | Недопустимый тип ключа; ожидается строка, предоставлено %given%.      |
| Swedish                | Ogiltig nyckeltyp; förväntad sträng, %given% given.                   |
| Turkish                | Geçersiz anahtar türü; dize bekleniyor, %given% verildi.              |
| Ukrainian              | Недійсний тип ключа; очікується рядок, надано %given%.                |
| Chinese (Simplified)   | 无效的键类型；期望字符串，提供了%given%。                             |

### `collection.invalid_position`

| Locale                 | Translation          |
| ---------------------- | -------------------- |
| German                 | Ungültige Position   |
| English                | Invalid position     |
| Spanish                | Posición inválida    |
| French                 | Position invalide    |
| Italian                | Posizione non valida |
| Japanese               | 無効な位置です       |
| Korean                 | 잘못된 위치          |
| Dutch                  | Ongeldige positie    |
| Portuguese (Brazilian) | Posição inválida     |
| Russian                | Недопустимая позиция |
| Swedish                | Ogiltig position     |
| Turkish                | Geçersiz konum       |
| Ukrainian              | Недійсна позиція     |
| Chinese (Simplified)   | 无效的位置           |

### `collection.invalid_value_type`

| Locale                 | Translation                                                       |
| ---------------------- | ----------------------------------------------------------------- |
| German                 | Erwartete Instanz von %expected%, %given% gegeben.                |
| English                | Expected instance of %expected%, %given% given.                   |
| Spanish                | Se esperaba una instancia de %expected%, se proporcionó %given%.  |
| French                 | Instance attendue de %expected%, %given% donné.                   |
| Italian                | Attesa istanza di %expected%, fornito %given%.                    |
| Japanese               | %expected%のインスタンスが期待されます。%given%が提供されました。 |
| Korean                 | %expected%의 인스턴스가 예상됩니다. %given%이 제공되었습니다.     |
| Dutch                  | Verwacht instantie van %expected%, %given% gegeven.               |
| Portuguese (Brazilian) | Esperada instância de %expected%, %given% fornecido.              |
| Russian                | Ожидается экземпляр %expected%, предоставлено %given%.            |
| Swedish                | Förväntad instans av %expected%, %given% given.                   |
| Turkish                | %expected% örneği bekleniyor, %given% verildi.                    |
| Ukrainian              | Очікується екземпляр %expected%, надано %given%.                  |
| Chinese (Simplified)   | 期望%expected%的实例，提供了%given%。                             |

### `collection.key_must_be_string`

| Locale                 | Translation                            |
| ---------------------- | -------------------------------------- |
| German                 | Schlüssel muss eine Zeichenkette sein. |
| English                | Key must be a string.                  |
| Spanish                | La clave debe ser una cadena.          |
| French                 | La clé doit être une chaîne.           |
| Italian                | La chiave deve essere una stringa.     |
| Japanese               | キーは文字列である必要があります。     |
| Korean                 | 키는 문자열이어야 합니다.              |
| Dutch                  | Sleutel moet een string zijn.          |
| Portuguese (Brazilian) | Chave deve ser uma string.             |
| Russian                | Ключ должен быть строкой.              |
| Swedish                | Nyckel måste vara en sträng.           |
| Turkish                | Anahtar bir dize olmalıdır.            |
| Ukrainian              | Ключ має бути рядком.                  |
| Chinese (Simplified)   | 键必须是字符串。                       |

### `collection.undefined_item_type`

| Locale                 | Translation                                                                                                            |
| ---------------------- | ---------------------------------------------------------------------------------------------------------------------- |
| German                 | Undefinierter Elementtyp für %class%. Definieren Sie die $itemType-Eigenschaft oder überschreiben Sie den Konstruktor. |
| English                | Undefined item type for %class%. Define the $itemType property or override the constructor.                            |
| Spanish                | Tipo de elemento indefinido para %class%. Define la propiedad $itemType o sobrescribe el constructor.                  |
| French                 | Type d&#039;élément non défini pour %class%. Définissez la propriété $itemType ou surchargez le constructeur.          |
| Italian                | Tipo di elemento non definito per %class%. Definire la proprietà $itemType o sovrascrivere il costruttore.             |
| Japanese               | %class%のアイテムタイプが未定義です。$itemTypeプロパティを定義するかコンストラクターをオーバーライドしてください。     |
| Korean                 | %class%의 항목 타입이 정의되지 않았습니다. $itemType 속성을 정의하거나 생성자를 재정의하세요.                          |
| Dutch                  | Ongedefinieerd itemtype voor %class%. Definieer de $itemType eigenschap of overschrijf de constructor.                 |
| Portuguese (Brazilian) | Tipo de item indefinido para %class%. Defina a propriedade $itemType ou sobrescreva o construtor.                      |
| Russian                | Неопределенный тип элемента для %class%. Определите свойство $itemType или переопределите конструктор.                 |
| Swedish                | Odefinierad objekttyp för %class%. Definiera $itemType-egenskapen eller åsidosätt konstruktorn.                        |
| Turkish                | %class% için tanımlanmamış öğe türü. $itemType özelliğini tanımlayın veya yapıcıyı geçersiz kılın.                     |
| Ukrainian              | Невизначений тип елемента для %class%. Визначте властивість $itemType або перевизначте конструктор.                    |
| Chinese (Simplified)   | %class%的项目类型未定义。请定义$itemType属性或覆盖构造函数。                                                           |

### `exception.config.http_client_missing`

| Locale                 | Translation                             |
| ---------------------- | --------------------------------------- |
| German                 | HTTP-Client ist nicht konfiguriert      |
| English                | HTTP client is not configured           |
| Spanish                | El cliente HTTP no está configurado     |
| French                 | Le client HTTP n&#039;est pas configuré |
| Italian                | Client HTTP non configurato             |
| Japanese               | HTTPクライアントが設定されていません    |
| Korean                 | HTTP 클라이언트가 구성되지 않았습니다   |
| Dutch                  | HTTP-client is niet geconfigureerd      |
| Portuguese (Brazilian) | Cliente HTTP não está configurado       |
| Russian                | HTTP клиент не настроен                 |
| Swedish                | HTTP-klient är inte konfigurerad        |
| Turkish                | HTTP istemci yapılandırılmamış          |
| Ukrainian              | HTTP клієнт не налаштований             |
| Chinese (Simplified)   | HTTP客户端未配置                        |

### `exception.config.http_request_factory_missing`

| Locale                 | Translation                                            |
| ---------------------- | ------------------------------------------------------ |
| German                 | HTTP-Request-Factory ist nicht konfiguriert            |
| English                | HTTP request factory is not configured                 |
| Spanish                | La fábrica de solicitudes HTTP no está configurada     |
| French                 | La fabrique de requêtes HTTP n&#039;est pas configurée |
| Italian                | Factory delle richieste HTTP non configurata           |
| Japanese               | HTTPリクエストファクトリが設定されていません           |
| Korean                 | HTTP 요청 팩토리가 구성되지 않았습니다                 |
| Dutch                  | HTTP-verzoek factory is niet geconfigureerd            |
| Portuguese (Brazilian) | Factory de requisição HTTP não está configurada        |
| Russian                | Фабрика HTTP запросов не настроена                     |
| Swedish                | HTTP-begäranfabrik är inte konfigurerad                |
| Turkish                | HTTP istek fabrikası yapılandırılmamış                 |
| Ukrainian              | Фабрика HTTP запитів не налаштована                    |
| Chinese (Simplified)   | HTTP请求工厂未配置                                     |

### `exception.config.http_response_factory_missing`

| Locale                 | Translation                                            |
| ---------------------- | ------------------------------------------------------ |
| German                 | HTTP-Response-Factory ist nicht konfiguriert           |
| English                | HTTP response factory is not configured                |
| Spanish                | La fábrica de respuestas HTTP no está configurada      |
| French                 | La fabrique de réponses HTTP n&#039;est pas configurée |
| Italian                | Factory delle risposte HTTP non configurata            |
| Japanese               | HTTPレスポンスファクトリが設定されていません           |
| Korean                 | HTTP 응답 팩토리가 구성되지 않았습니다                 |
| Dutch                  | HTTP-respons factory is niet geconfigureerd            |
| Portuguese (Brazilian) | Factory de resposta HTTP não está configurada          |
| Russian                | Фабрика HTTP ответов не настроена                      |
| Swedish                | HTTP-svarsfabrik är inte konfigurerad                  |
| Turkish                | HTTP yanıt fabrikası yapılandırılmamış                 |
| Ukrainian              | Фабрика HTTP відповідей не налаштована                 |
| Chinese (Simplified)   | HTTP响应工厂未配置                                     |

### `exception.config.http_stream_factory_missing`

| Locale                 | Translation                                        |
| ---------------------- | -------------------------------------------------- |
| German                 | HTTP-Stream-Factory ist nicht konfiguriert         |
| English                | HTTP stream factory is not configured              |
| Spanish                | La fábrica de streams HTTP no está configurada     |
| French                 | La fabrique de flux HTTP n&#039;est pas configurée |
| Italian                | Factory degli stream HTTP non configurata          |
| Japanese               | HTTPストリームファクトリが設定されていません       |
| Korean                 | HTTP 스트림 팩토리가 구성되지 않았습니다           |
| Dutch                  | HTTP-stream factory is niet geconfigureerd         |
| Portuguese (Brazilian) | Factory de stream HTTP não está configurada        |
| Russian                | Фабрика HTTP потоков не настроена                  |
| Swedish                | HTTP-strömfabrik är inte konfigurerad              |
| Turkish                | HTTP akış fabrikası yapılandırılmamış              |
| Ukrainian              | Фабрика HTTP потоків не налаштована                |
| Chinese (Simplified)   | HTTP流工厂未配置                                   |

### `exception.config.invalid_language`

| Locale                 | Translation                                         |
| ---------------------- | --------------------------------------------------- |
| German                 | Ungültiger Sprachcode bereitgestellt: %language%    |
| English                | Invalid language code provided: %language%          |
| Spanish                | Código de idioma inválido proporcionado: %language% |
| French                 | Code de langue invalide fourni : %language%         |
| Italian                | Codice lingua non valido fornito: %language%        |
| Japanese               | 無効な言語コードが提供されました: %language%        |
| Korean                 | 잘못된 언어 코드가 제공되었습니다: %language%       |
| Dutch                  | Ongeldige taalcode verstrekt: %language%            |
| Portuguese (Brazilian) | Código de idioma inválido fornecido: %language%     |
| Russian                | Предоставлен недопустимый код языка: %language%     |
| Swedish                | Ogiltig språkkod tillhandahållen: %language%        |
| Turkish                | Geçersiz dil kodu sağlandı: %language%              |
| Ukrainian              | Надано недійсний код мови: %language%               |
| Chinese (Simplified)   | 提供的语言代码无效：%language%                      |

### `exception.config.invalid_retry_count`

| Locale                 | Translation                                               |
| ---------------------- | --------------------------------------------------------- |
| German                 | Ungültige Wiederholungsanzahl bereitgestellt: %retries%   |
| English                | Invalid retry count provided: %retries%                   |
| Spanish                | Número de reintentos inválido proporcionado: %retries%    |
| French                 | Nombre de tentatives invalide fourni : %retries%          |
| Italian                | Numero di tentativi non valido fornito: %retries%         |
| Japanese               | 無効な再試行回数が提供されました: %retries%               |
| Korean                 | 잘못된 재시도 횟수가 제공되었습니다: %retries%            |
| Dutch                  | Ongeldig aantal herhalingen verstrekt: %retries%          |
| Portuguese (Brazilian) | Contagem de tentativas inválida fornecida: %retries%      |
| Russian                | Предоставлено недопустимое количество повторов: %retries% |
| Swedish                | Ogiltigt antal återförsök tillhandahållet: %retries%      |
| Turkish                | Geçersiz yeniden deneme sayısı sağlandı: %retries%        |
| Ukrainian              | Надано недійсну кількість повторів: %retries%             |
| Chinese (Simplified)   | 提供的重试次数无效：%retries%                             |

### `exception.config.invalid_url`

| Locale                 | Translation                                                                                                                                              |
| ---------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------- |
| German                 | Ungültige URL bereitgestellt: %url%. Verwenden Sie eine http://- oder https://-URL mit einem Host und ohne Benutzerinformationen, Abfrage oder Fragment. |
| English                | Invalid URL provided: %url%. Use an http:// or https:// URL with a host and no user info, query, or fragment.                                            |
| Spanish                | URL inválida proporcionada: %url%. Use una URL http:// o https:// con un host y sin información de usuario, consulta ni fragmento.                       |
| French                 | URL invalide fournie : %url%. Utilisez une URL http:// ou https:// avec un hôte et sans informations d&#039;utilisateur, requête ni fragment.            |
| Italian                | URL non valido fornito: %url%. Usa un URL http:// o https:// con un host e senza informazioni utente, query o frammento.                                 |
| Japanese               | 無効なURLが提供されました: %url%。ホストを含み、ユーザー情報、クエリ、フラグメントを含まない http:// または https:// の URL を使用してください。         |
| Korean                 | 잘못된 URL이 제공되었습니다: %url%. 호스트가 있고 사용자 정보, 쿼리, 프래그먼트가 없는 http:// 또는 https:// URL을 사용하세요.                           |
| Dutch                  | Ongeldige URL verstrekt: %url%. Gebruik een http://- of https://-URL met een host en zonder gebruikersgegevens, query of fragment.                       |
| Portuguese (Brazilian) | URL inválida fornecida: %url%. Use uma URL http:// ou https:// com um host e sem informações de usuário, consulta ou fragmento.                          |
| Russian                | Предоставлен недопустимый URL: %url%. Используйте URL http:// или https:// с хостом и без данных пользователя, строки запроса или фрагмента.             |
| Swedish                | Ogiltig URL tillhandahållen: %url%. Använd en http://- eller https://-URL med en värd och utan användarinformation, frågesträng eller fragment.          |
| Turkish                | Geçersiz URL sağlandı: %url%. Ana makine adı içeren; kullanıcı bilgisi, sorgu veya parça içermeyen bir http:// ya da https:// URL kullanın.              |
| Ukrainian              | Надано недійсний URL: %url%. Використовуйте URL http:// або https:// з хостом і без даних користувача, рядка запиту чи фрагмента.                        |
| Chinese (Simplified)   | 提供的URL无效：%url%。请使用包含主机、且不含用户信息、查询或片段的 http:// 或 https:// URL。                                                             |

### `consistency.higher_consistency.description`

| Locale                 | Translation                                                                                                              |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------ |
| German                 | Priorisiert Datenkonsistenz über Abfrageleistung und gewährleistet die aktuellsten Ergebnisse                            |
| English                | Prioritizes data consistency over query performance, ensuring the most up-to-date results                                |
| Spanish                | Prioriza la consistencia de datos sobre el rendimiento de consultas, asegurando los resultados más actualizados          |
| French                 | Privilégie la cohérence des données par rapport aux performances de requête, garantissant les résultats les plus récents |
| Italian                | Prioritizza la coerenza dei dati rispetto alle prestazioni delle query, garantendo i risultati più aggiornati            |
| Japanese               | クエリパフォーマンスよりもデータ整合性を優先し、最新の結果を保証します                                                   |
| Korean                 | 쿼리 성능보다 데이터 일관성을 우선시하여 가장 최신 결과를 보장합니다                                                     |
| Dutch                  | Geeft prioriteit aan dataconsistentie boven queryprestaties, zorgt voor de meest actuele resultaten                      |
| Portuguese (Brazilian) | Prioriza consistência de dados sobre performance de consulta, garantindo resultados mais atualizados                     |
| Russian                | Приоритизирует согласованность данных над производительностью запросов, обеспечивая самые актуальные результаты          |
| Swedish                | Prioriterar datakonsistens över frågeprestanda, säkerställer de mest uppdaterade resultaten                              |
| Turkish                | Sorgu performansından ziyade veri tutarlılığını önceleyerek en güncel sonuçları sağlar                                   |
| Ukrainian              | Пріоритизує узгодженість даних над продуктивністю запитів, забезпечуючи найновіші результати                             |
| Chinese (Simplified)   | 优先考虑数据一致性而非查询性能，确保最新的结果                                                                           |

### `consistency.minimize_latency.description`

| Locale                 | Translation                                                                                                                               |
| ---------------------- | ----------------------------------------------------------------------------------------------------------------------------------------- |
| German                 | Priorisiert Abfrageleistung über Datenkonsistenz, verwendet möglicherweise leicht veraltete Daten                                         |
| English                | Prioritizes query performance over data consistency, potentially using slightly stale data                                                |
| Spanish                | Prioriza el rendimiento de consultas sobre la consistencia de datos, potencialmente usando datos ligeramente obsoletos                    |
| French                 | Privilégie les performances de requête par rapport à la cohérence des données, utilisant potentiellement des données légèrement obsolètes |
| Italian                | Prioritizza le prestazioni delle query rispetto alla coerenza dei dati, potenzialmente utilizzando dati leggermente obsoleti              |
| Japanese               | データ整合性よりもクエリパフォーマンスを優先し、わずかに古いデータを使用する可能性があります                                              |
| Korean                 | 데이터 일관성보다 쿼리 성능을 우선시하여 약간 오래된 데이터를 사용할 수 있습니다                                                          |
| Dutch                  | Geeft prioriteit aan queryprestaties boven dataconsistentie, mogelijk met gebruik van enigszins verouderde data                           |
| Portuguese (Brazilian) | Prioriza performance de consulta sobre consistência de dados, potencialmente usando dados ligeiramente desatualizados                     |
| Russian                | Приоритизирует производительность запросов над согласованностью данных, потенциально используя слегка устаревшие данные                   |
| Swedish                | Prioriterar frågeprestanda över datakonsistens, potentiellt använder något föråldrad data                                                 |
| Turkish                | Veri tutarlılığından ziyade sorgu performansını önceleyerek potansiyel olarak biraz eski veri kullanır                                    |
| Ukrainian              | Пріоритизує продуктивність запитів над узгодженістю даних, потенційно використовуючи дещо застарілі дані                                  |
| Chinese (Simplified)   | 优先考虑查询性能而非数据一致性，可能使用稍旧的数据                                                                                        |

### `consistency.unspecified.description`

| Locale                 | Translation                                                                                       |
| ---------------------- | ------------------------------------------------------------------------------------------------- |
| German                 | Verwendet die Standard-Konsistenzebene, die durch die OpenFGA-Serverkonfiguration bestimmt wird   |
| English                | Uses the default consistency level determined by the OpenFGA server configuration                 |
| Spanish                | Usa el nivel de consistencia predeterminado determinado por la configuración del servidor OpenFGA |
| French                 | Utilise le niveau de cohérence par défaut déterminé par la configuration du serveur OpenFGA       |
| Italian                | Utilizza il livello di coerenza predefinito determinato dalla configurazione del server OpenFGA   |
| Japanese               | OpenFGAサーバー設定によって決定されるデフォルトの整合性レベルを使用します                         |
| Korean                 | OpenFGA 서버 구성에 의해 결정되는 기본 일관성 수준을 사용합니다                                   |
| Dutch                  | Gebruikt het standaard consistentieniveau bepaald door de OpenFGA-serverconfiguratie              |
| Portuguese (Brazilian) | Usa o nível de consistência padrão determinado pela configuração do servidor OpenFGA              |
| Russian                | Использует уровень согласованности по умолчанию, определяемый конфигурацией сервера OpenFGA       |
| Swedish                | Använder standardkonsistensnivån som bestäms av OpenFGA-serverkonfigurationen                     |
| Turkish                | OpenFGA sunucu yapılandırması tarafından belirlenen varsayılan tutarlılık seviyesini kullanır     |
| Ukrainian              | Використовує рівень узгодженості за замовчуванням, визначений конфігурацією сервера OpenFGA       |
| Chinese (Simplified)   | 使用由OpenFGA服务器配置确定的默认一致性级别                                                       |

### `dsl.duplicate_condition`

| Locale                 | Translation                                                |
| ---------------------- | ---------------------------------------------------------- |
| German                 | Die Bedingung %condition% ist mehr als einmal definiert.   |
| English                | Condition %condition% is defined more than once.           |
| Spanish                | La condición %condition% está definida más de una vez.     |
| French                 | La condition %condition% est définie plus d&#039;une fois. |
| Italian                | La condizione %condition% è definita più di una volta.     |
| Japanese               | 条件 %condition% が複数回定義されています。                |
| Korean                 | 조건 %condition%이(가) 두 번 이상 정의되었습니다.          |
| Dutch                  | Voorwaarde %condition% is meer dan eens gedefinieerd.      |
| Portuguese (Brazilian) | A condição %condition% está definida mais de uma vez.      |
| Russian                | Условие %condition% определено более одного раза.          |
| Swedish                | Villkoret %condition% är definierat mer än en gång.        |
| Turkish                | %condition% koşulu birden fazla kez tanımlanmış.           |
| Ukrainian              | Умову %condition% визначено більше одного разу.            |
| Chinese (Simplified)   | 条件 %condition% 被定义了多次。                            |

### `dsl.duplicate_condition_parameter`

| Locale                 | Translation                                                                     |
| ---------------------- | ------------------------------------------------------------------------------- |
| German                 | Die Bedingung %condition% definiert den Parameter %parameter% mehr als einmal.  |
| English                | Condition %condition% defines the parameter %parameter% more than once.         |
| Spanish                | La condición %condition% define el parámetro %parameter% más de una vez.        |
| French                 | La condition %condition% définit le paramètre %parameter% plus d&#039;une fois. |
| Italian                | La condizione %condition% definisce il parametro %parameter% più di una volta.  |
| Japanese               | 条件 %condition% でパラメーター %parameter% が複数回定義されています。          |
| Korean                 | 조건 %condition%에서 매개변수 %parameter%을(를) 두 번 이상 정의했습니다.        |
| Dutch                  | Voorwaarde %condition% definieert de parameter %parameter% meer dan eens.       |
| Portuguese (Brazilian) | A condição %condition% define o parâmetro %parameter% mais de uma vez.          |
| Russian                | Условие %condition% определяет параметр %parameter% более одного раза.          |
| Swedish                | Villkoret %condition% definierar parametern %parameter% mer än en gång.         |
| Turkish                | %condition% koşulu %parameter% parametresini birden fazla kez tanımlıyor.       |
| Ukrainian              | Умова %condition% визначає параметр %parameter% більше одного разу.             |
| Chinese (Simplified)   | 条件 %condition% 多次定义了参数 %parameter%。                                   |

### `dsl.duplicate_relation`

| Locale                 | Translation                                                             |
| ---------------------- | ----------------------------------------------------------------------- |
| German                 | Die Relation %relation% ist im Typ %type% mehr als einmal definiert.    |
| English                | Relation %relation% is defined more than once in type %type%.           |
| Spanish                | La relación %relation% está definida más de una vez en el tipo %type%.  |
| French                 | La relation %relation% est définie plus d’une fois dans le type %type%. |
| Italian                | La relazione %relation% è definita più di una volta nel tipo %type%.    |
| Japanese               | リレーション %relation% が型 %type% で複数回定義されています。          |
| Korean                 | 관계 %relation%이(가) 타입 %type%에서 두 번 이상 정의되었습니다.        |
| Dutch                  | Relatie %relation% is meer dan eens gedefinieerd in type %type%.        |
| Portuguese (Brazilian) | A relação %relation% está definida mais de uma vez no tipo %type%.      |
| Russian                | Отношение %relation% определено в типе %type% более одного раза.        |
| Swedish                | Relationen %relation% är definierad mer än en gång i typen %type%.      |
| Turkish                | %relation% ilişkisi %type% türünde birden fazla kez tanımlanmış.        |
| Ukrainian              | Відношення %relation% визначено в типі %type% більше одного разу.       |
| Chinese (Simplified)   | 关系 %relation% 在类型 %type% 中被多次定义。                            |

### `dsl.duplicate_type`

| Locale                 | Translation                                   |
| ---------------------- | --------------------------------------------- |
| German                 | Der Typ %type% ist mehr als einmal definiert. |
| English                | Type %type% is defined more than once.        |
| Spanish                | El tipo %type% está definido más de una vez.  |
| French                 | Le type %type% est défini plus d’une fois.    |
| Italian                | Il tipo %type% è definito più di una volta.   |
| Japanese               | 型 %type% が複数回定義されています。          |
| Korean                 | 타입 %type%이(가) 두 번 이상 정의되었습니다.  |
| Dutch                  | Type %type% is meer dan eens gedefinieerd.    |
| Portuguese (Brazilian) | O tipo %type% está definido mais de uma vez.  |
| Russian                | Тип %type% определён более одного раза.       |
| Swedish                | Typen %type% är definierad mer än en gång.    |
| Turkish                | %type% türü birden fazla kez tanımlanmış.     |
| Ukrainian              | Тип %type% визначено більше одного разу.      |
| Chinese (Simplified)   | 类型 %type% 被多次定义。                      |

### `dsl.input_empty`

| Locale                 | Translation                                   |
| ---------------------- | --------------------------------------------- |
| German                 | Eingabezeichenkette darf nicht leer sein      |
| English                | Input string cannot be empty                  |
| Spanish                | La cadena de entrada no puede estar vacía     |
| French                 | La chaîne d&#039;entrée ne peut pas être vide |
| Italian                | La stringa di input non può essere vuota      |
| Japanese               | 入力文字列を空にすることはできません          |
| Korean                 | 입력 문자열은 비어있을 수 없습니다            |
| Dutch                  | Invoerstring kan niet leeg zijn               |
| Portuguese (Brazilian) | String de entrada não pode estar vazia        |
| Russian                | Строка ввода не может быть пустой             |
| Swedish                | Inmatningssträngen kan inte vara tom          |
| Turkish                | Giriş dizesi boş olamaz                       |
| Ukrainian              | Рядок введення не може бути порожнім          |
| Chinese (Simplified)   | 输入字符串不能为空                            |

### `dsl.input_too_large`

| Locale                 | Translation                                                |
| ---------------------- | ---------------------------------------------------------- |
| German                 | Die DSL-Eingabe ist größer als das Limit von %limit% Bytes |
| English                | DSL input is larger than the limit of %limit% bytes        |
| Spanish                | La entrada DSL supera el límite de %limit% bytes           |
| French                 | L&#039;entrée DSL dépasse la limite de %limit% octets      |
| Italian                | L&#039;input DSL supera il limite di %limit% byte          |
| Japanese               | DSL入力が上限の%limit%バイトを超えています                 |
| Korean                 | DSL 입력이 제한인 %limit%바이트보다 큽니다                 |
| Dutch                  | DSL-invoer is groter dan de limiet van %limit% bytes       |
| Portuguese (Brazilian) | A entrada DSL é maior que o limite de %limit% bytes        |
| Russian                | Ввод DSL превышает ограничение в %limit% байт              |
| Swedish                | DSL-inmatningen är större än gränsen på %limit% byte       |
| Turkish                | DSL girişi %limit% bayt sınırından büyük                   |
| Ukrainian              | Введення DSL перевищує обмеження в %limit% байт            |
| Chinese (Simplified)   | DSL输入超过了%limit%字节的限制                             |

### `dsl.invalid_computed_userset`

| Locale                 | Translation                                   |
| ---------------------- | --------------------------------------------- |
| German                 | Ungültiges berechnetes Benutzerset            |
| English                | Invalid computed userset                      |
| Spanish                | Conjunto de usuarios calculado inválido       |
| French                 | Ensemble d&#039;utilisateurs calculé invalide |
| Italian                | Set di utenti calcolato non valido            |
| Japanese               | 無効な計算済みユーザーセットです              |
| Korean                 | 잘못된 계산된 사용자 집합                     |
| Dutch                  | Ongeldige berekende gebruikersset             |
| Portuguese (Brazilian) | Conjunto de usuários computado inválido       |
| Russian                | Недопустимый вычисленный набор пользователей  |
| Swedish                | Ogiltig beräknad användaruppsättning          |
| Turkish                | Geçersiz hesaplanmış kullanıcı kümesi         |
| Ukrainian              | Недійсний обчислений набір користувачів       |
| Chinese (Simplified)   | 无效的计算用户集                              |

### `dsl.invalid_computed_userset_relation`

| Locale                 | Translation                                                                       |
| ---------------------- | --------------------------------------------------------------------------------- |
| German                 | Berechnete Benutzerset-Relation darf nicht leer sein.                             |
| English                | Computed userset relation cannot be empty.                                        |
| Spanish                | La relación del userset computado no puede estar vacía.                           |
| French                 | La relation de l&#039;ensemble d&#039;utilisateurs calculé ne peut pas être vide. |
| Italian                | La relazione del set di utenti calcolato non può essere vuota.                    |
| Japanese               | 計算済みユーザーセットの関係を空にすることはできません。                          |
| Korean                 | 계산된 사용자 집합 관계는 비어있을 수 없습니다.                                   |
| Dutch                  | Berekende gebruikersset relatie kan niet leeg zijn.                               |
| Portuguese (Brazilian) | Relação do conjunto de usuários computado não pode estar vazia.                   |
| Russian                | Отношение вычисленного набора пользователей не может быть пустым.                 |
| Swedish                | Beräknad användaruppsättnings relation kan inte vara tom.                         |
| Turkish                | Hesaplanmış kullanıcı kümesi ilişkisi boş olamaz.                                 |
| Ukrainian              | Відношення обчисленого набору користувачів не може бути порожнім.                 |
| Chinese (Simplified)   | 计算用户集关系不能为空。                                                          |

### `dsl.invalid_condition`

| Locale                 | Translation                                                                                                                                                                                                                                                                                                                                                  |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| German                 | Der Bedingungsblock kann nicht gelesen werden. Schreiben Sie ihn als &quot;condition name(parameter: type) { expression }&quot;, nach jeder Typdefinition, mit allen Zeichenketten und geschweiften Klammern darin geschlossen und mit nichts außer einem Kommentar oder einer weiteren Bedingung nach seiner schließenden geschweiften Klammer: %condition% |
| English                | Condition block cannot be read. Write it as &quot;condition name(parameter: type) { expression }&quot;, after every type definition, with every string and brace in it closed, and with nothing but a comment or another condition after its closing brace: %condition%                                                                                      |
| Spanish                | No se puede leer el bloque de condición. Escríbalo como &quot;condition name(parameter: type) { expression }&quot;, después de todas las definiciones de tipo, con todas sus cadenas y llaves cerradas y sin nada más que un comentario u otra condición después de su llave de cierre: %condition%                                                          |
| French                 | Le bloc de condition ne peut pas être lu. Écrivez-le sous la forme &quot;condition name(parameter: type) { expression }&quot;, après toutes les définitions de type, avec toutes ses chaînes et accolades fermées, et sans rien d’autre qu’un commentaire ou une autre condition après son accolade fermante : %condition%                                   |
| Italian                | Impossibile leggere il blocco di condizione. Scrivilo nella forma &quot;condition name(parameter: type) { expression }&quot;, dopo tutte le definizioni di tipo, con tutte le stringhe e le parentesi graffe al suo interno chiuse e con al più un commento o un’altra condizione dopo la parentesi graffa di chiusura: %condition%                          |
| Japanese               | 条件ブロックを読み取れません。&quot;condition name(parameter: type) { expression }&quot; の形式で、すべての型定義の後に書き、ブロック内の文字列と波かっこをすべて閉じ、閉じ波かっこの後にはコメントか別の条件以外を置かないでください: %condition%                                                                                                           |
| Korean                 | 조건 블록을 읽을 수 없습니다. &quot;condition name(parameter: type) { expression }&quot; 형식으로 모든 타입 정의 뒤에 작성하고, 블록 안의 모든 문자열과 중괄호를 닫으며, 닫는 중괄호 뒤에는 주석이나 다른 조건만 두세요: %condition%                                                                                                                         |
| Dutch                  | Voorwaardeblok kan niet worden gelezen. Schrijf het als &quot;condition name(parameter: type) { expression }&quot;, na elke typedefinitie, met elke tekenreeks en accolade erin gesloten, en met niets dan een opmerking of een andere voorwaarde na de sluitende accolade: %condition%                                                                      |
| Portuguese (Brazilian) | Não é possível ler o bloco de condição. Escreva-o como &quot;condition name(parameter: type) { expression }&quot;, depois de todas as definições de tipo, com todas as strings e chaves dentro dele fechadas e sem nada além de um comentário ou outra condição após a chave de fechamento: %condition%                                                      |
| Russian                | Не удаётся прочитать блок условия. Запишите его в виде &quot;condition name(parameter: type) { expression }&quot; после всех определений типов, закрыв в нём все строки и фигурные скобки, и без чего-либо, кроме комментария или другого условия, после закрывающей фигурной скобки: %condition%                                                            |
| Swedish                | Villkorsblocket kan inte läsas. Skriv det som &quot;condition name(parameter: type) { expression }&quot;, efter alla typdefinitioner, med alla strängar och klammerparenteser i det stängda och med inget annat än en kommentar eller ett annat villkor efter dess avslutande klammerparentes: %condition%                                                   |
| Turkish                | Koşul bloğu okunamıyor. Bunu &quot;condition name(parameter: type) { expression }&quot; biçiminde, tüm tür tanımlarından sonra, içindeki tüm dizeleri ve süslü parantezleri kapatarak ve kapanış süslü parantezinden sonra yalnızca bir yorum ya da başka bir koşul olacak şekilde yazın: %condition%                                                        |
| Ukrainian              | Не вдається прочитати блок умови. Запишіть його у вигляді &quot;condition name(parameter: type) { expression }&quot; після всіх визначень типів, закривши в ньому всі рядки та фігурні дужки, і без нічого, крім коментаря або іншої умови, після закривної фігурної дужки: %condition%                                                                      |
| Chinese (Simplified)   | 无法读取条件块。请按 &quot;condition name(parameter: type) { expression }&quot; 的形式书写，放在所有类型定义之后，闭合块内的所有字符串和花括号，且右花括号之后只能有注释或另一个条件：%condition%                                                                                                                                                            |

### `dsl.invalid_condition_parameter`

| Locale                 | Translation                                                                                                                                                                                                                                                     |
| ---------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| German                 | Die Bedingung %condition% hat einen ungültigen Parameter &quot;%parameter%&quot;. Schreiben Sie jeden als &quot;name: type&quot;, wobei type bool, string, int, uint, double, duration, timestamp, ipaddress, map&lt;type&gt; oder list&lt;type&gt; ist.        |
| English                | Condition %condition% has an invalid parameter &quot;%parameter%&quot;. Write each as &quot;name: type&quot;, where type is bool, string, int, uint, double, duration, timestamp, ipaddress, map&lt;type&gt; or list&lt;type&gt;.                               |
| Spanish                | La condición %condition% tiene un parámetro no válido &quot;%parameter%&quot;. Escriba cada uno como &quot;name: type&quot;, donde type es bool, string, int, uint, double, duration, timestamp, ipaddress, map&lt;type&gt; o list&lt;type&gt;.                 |
| French                 | La condition %condition% a un paramètre non valide &quot;%parameter%&quot;. Écrivez chacun sous la forme &quot;name: type&quot;, où type est bool, string, int, uint, double, duration, timestamp, ipaddress, map&lt;type&gt; ou list&lt;type&gt;.              |
| Italian                | La condizione %condition% ha un parametro non valido &quot;%parameter%&quot;. Scrivi ciascuno come &quot;name: type&quot;, dove type è bool, string, int, uint, double, duration, timestamp, ipaddress, map&lt;type&gt; o list&lt;type&gt;.                     |
| Japanese               | 条件 %condition% のパラメーター &quot;%parameter%&quot; が無効です。各パラメーターを &quot;name: type&quot; の形式で書いてください。type は bool、string、int、uint、double、duration、timestamp、ipaddress、map&lt;type&gt;、list&lt;type&gt; のいずれかです。 |
| Korean                 | 조건 %condition%에 잘못된 매개변수 &quot;%parameter%&quot;가 있습니다. 각 매개변수를 &quot;name: type&quot; 형식으로 작성하세요. type은 bool, string, int, uint, double, duration, timestamp, ipaddress, map&lt;type&gt; 또는 list&lt;type&gt;입니다.           |
| Dutch                  | Voorwaarde %condition% heeft een ongeldige parameter &quot;%parameter%&quot;. Schrijf elke parameter als &quot;name: type&quot;, waarbij type bool, string, int, uint, double, duration, timestamp, ipaddress, map&lt;type&gt; of list&lt;type&gt; is.          |
| Portuguese (Brazilian) | A condição %condition% tem um parâmetro inválido &quot;%parameter%&quot;. Escreva cada um como &quot;name: type&quot;, em que type é bool, string, int, uint, double, duration, timestamp, ipaddress, map&lt;type&gt; ou list&lt;type&gt;.                      |
| Russian                | Условие %condition% содержит недопустимый параметр &quot;%parameter%&quot;. Записывайте каждый параметр как &quot;name: type&quot;, где type — bool, string, int, uint, double, duration, timestamp, ipaddress, map&lt;type&gt; или list&lt;type&gt;.           |
| Swedish                | Villkoret %condition% har en ogiltig parameter &quot;%parameter%&quot;. Skriv var och en som &quot;name: type&quot;, där type är bool, string, int, uint, double, duration, timestamp, ipaddress, map&lt;type&gt; eller list&lt;type&gt;.                       |
| Turkish                | %condition% koşulunda geçersiz bir &quot;%parameter%&quot; parametresi var. Her birini &quot;name: type&quot; biçiminde yazın; type bool, string, int, uint, double, duration, timestamp, ipaddress, map&lt;type&gt; veya list&lt;type&gt; olmalıdır.           |
| Ukrainian              | Умова %condition% має недійсний параметр &quot;%parameter%&quot;. Записуйте кожен параметр як &quot;name: type&quot;, де type — bool, string, int, uint, double, duration, timestamp, ipaddress, map&lt;type&gt; або list&lt;type&gt;.                          |
| Chinese (Simplified)   | 条件 %condition% 的参数 &quot;%parameter%&quot; 无效。请将每个参数写成 &quot;name: type&quot;，其中 type 为 bool、string、int、uint、double、duration、timestamp、ipaddress、map&lt;type&gt; 或 list&lt;type&gt;。                                              |

### `dsl.nesting_too_deep`

| Locale                 | Translation                                                                            |
| ---------------------- | -------------------------------------------------------------------------------------- |
| German                 | Der DSL-Ausdruck verschachtelt Klammern tiefer als das Limit von %limit% Ebenen        |
| English                | DSL expression nests parentheses deeper than the limit of %limit% levels               |
| Spanish                | La expresión DSL anida paréntesis por encima del límite de %limit% niveles             |
| French                 | L&#039;expression DSL imbrique des parenthèses au-delà de la limite de %limit% niveaux |
| Italian                | L&#039;espressione DSL annida le parentesi oltre il limite di %limit% livelli          |
| Japanese               | DSL式の括弧のネストが上限の%limit%レベルを超えています                                 |
| Korean                 | DSL 표현식의 괄호 중첩이 제한인 %limit%단계보다 깊습니다                               |
| Dutch                  | DSL-expressie nest haakjes dieper dan de limiet van %limit% niveaus                    |
| Portuguese (Brazilian) | A expressão DSL aninha parênteses além do limite de %limit% níveis                     |
| Russian                | Выражение DSL вкладывает скобки глубже ограничения в %limit% уровней                   |
| Swedish                | DSL-uttrycket nästlar parenteser djupare än gränsen på %limit% nivåer                  |
| Turkish                | DSL ifadesi parantezleri %limit% düzey sınırından daha derine iç içe yerleştiriyor     |
| Ukrainian              | Вираз DSL вкладає дужки глибше за обмеження в %limit% рівнів                           |
| Chinese (Simplified)   | DSL表达式的括号嵌套深度超过了%limit%层的限制                                           |

### `dsl.parse_failed`

| Locale                 | Translation                                  |
| ---------------------- | -------------------------------------------- |
| German                 | DSL-Eingabe konnte nicht geparst werden      |
| English                | Failed to parse DSL input                    |
| Spanish                | No se pudo analizar la entrada DSL           |
| French                 | Échec de l&#039;analyse de l&#039;entrée DSL |
| Italian                | Impossibile analizzare l&#039;input DSL      |
| Japanese               | DSL入力の解析に失敗しました                  |
| Korean                 | DSL 입력 구문분석에 실패했습니다             |
| Dutch                  | Verwerken van DSL-invoer is mislukt          |
| Portuguese (Brazilian) | Falha ao analisar entrada DSL                |
| Russian                | Не удалось разобрать ввод DSL                |
| Swedish                | Misslyckades med att tolka DSL-inmatning     |
| Turkish                | DSL girişi ayrıştırılamadı                   |
| Ukrainian              | Не вдалося розібрати введення DSL            |
| Chinese (Simplified)   | 解析DSL输入失败                              |

### `dsl.pattern_empty`

| Locale                 | Translation                        |
| ---------------------- | ---------------------------------- |
| German                 | Muster darf nicht leer sein        |
| English                | Pattern cannot be empty            |
| Spanish                | El patrón no puede estar vacío     |
| French                 | Le modèle ne peut pas être vide    |
| Italian                | Il pattern non può essere vuoto    |
| Japanese               | パターンを空にすることはできません |
| Korean                 | 패턴은 비어있을 수 없습니다        |
| Dutch                  | Patroon kan niet leeg zijn         |
| Portuguese (Brazilian) | Padrão não pode estar vazio        |
| Russian                | Шаблон не может быть пустым        |
| Swedish                | Mönstret kan inte vara tomt        |
| Turkish                | Desen boş olamaz                   |
| Ukrainian              | Шаблон не може бути порожнім       |
| Chinese (Simplified)   | 模式不能为空                       |

### `dsl.unbalanced_parentheses_closing`

| Locale                 | Translation                                                                                                 |
| ---------------------- | ----------------------------------------------------------------------------------------------------------- |
| German                 | Unausgeglichene Klammern: zu viele schließende Klammern an Position %position% in &quot;%term%&quot;        |
| English                | Unbalanced parentheses: too many closing parentheses at position %position% in &quot;%term%&quot;           |
| Spanish                | Paréntesis desequilibrados: demasiados paréntesis de cierre en la posición %position% de &quot;%term%&quot; |
| French                 | Parenthèses déséquilibrées : trop de parenthèses fermantes à la position %position% de &quot;%term%&quot;   |
| Italian                | Parentesi non bilanciate: troppe parentesi di chiusura alla posizione %position% di &quot;%term%&quot;      |
| Japanese               | 括弧の対応が取れていません: &quot;%term%&quot; の位置%position%に閉じ括弧が多すぎます                       |
| Korean                 | 불균형한 괄호: &quot;%term%&quot;의 위치 %position%에 닫는 괄호가 너무 많습니다                             |
| Dutch                  | Ongelijke haakjes: te veel sluithaakjes op positie %position% in &quot;%term%&quot;                         |
| Portuguese (Brazilian) | Parênteses desequilibrados: muitos parênteses de fechamento na posição %position% de &quot;%term%&quot;     |
| Russian                | Несбалансированные скобки: слишком много закрывающих скобок в позиции %position% в &quot;%term%&quot;       |
| Swedish                | Obalanserade parenteser: för många avslutande parenteser vid position %position% i &quot;%term%&quot;       |
| Turkish                | Dengesiz parantezler: &quot;%term%&quot; içinde %position% konumunda çok fazla kapanış parantezi            |
| Ukrainian              | Незбалансовані дужки: забагато закриваючих дужок у позиції %position% у &quot;%term%&quot;                  |
| Chinese (Simplified)   | 括号不匹配：&quot;%term%&quot; 中位置%position%有过多的右括号                                               |

### `dsl.unbalanced_parentheses_opening`

| Locale                 | Translation                                                                                       |
| ---------------------- | ------------------------------------------------------------------------------------------------- |
| German                 | Unausgeglichene Klammern: %count% ungeschlossene öffnende %parentheses% in &quot;%term%&quot;     |
| English                | Unbalanced parentheses: %count% unclosed opening %parentheses% in &quot;%term%&quot;              |
| Spanish                | Paréntesis desequilibrados: %count% %parentheses% de apertura sin cerrar en &quot;%term%&quot;    |
| French                 | Parenthèses déséquilibrées : %count% %parentheses% ouvrantes non fermées dans &quot;%term%&quot;  |
| Italian                | Parentesi non bilanciate: %count% %parentheses% di apertura non chiuse in &quot;%term%&quot;      |
| Japanese               | 括弧の対応が取れていません: &quot;%term%&quot; で%count%個の開き%parentheses%が閉じられていません |
| Korean                 | 불균형한 괄호: &quot;%term%&quot;에서 %count%개의 열린 %parentheses%가 닫히지 않았습니다          |
| Dutch                  | Ongelijke haakjes: %count% ongesloten %parentheses% in &quot;%term%&quot;                         |
| Portuguese (Brazilian) | Parênteses desequilibrados: %count% %parentheses% de abertura não fechados em &quot;%term%&quot;  |
| Russian                | Несбалансированные скобки: %count% незакрытых открывающих %parentheses% в &quot;%term%&quot;      |
| Swedish                | Obalanserade parenteser: %count% ostängda öppnande %parentheses% i &quot;%term%&quot;             |
| Turkish                | Dengesiz parantezler: &quot;%term%&quot; içinde %count% kapatılmamış açılış %parentheses%         |
| Ukrainian              | Незбалансовані дужки: %count% незакритих відкриваючих %parentheses% у &quot;%term%&quot;          |
| Chinese (Simplified)   | 括号不匹配：&quot;%term%&quot; 中有%count%个未关闭的%parentheses%                                 |

### `dsl.unrecognized_line`

| Locale                 | Translation                                                                                                                                                                                                                                                                                               |
| ---------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| German                 | Diese Zeile ist kein gültiges DSL: %line%. Jede Zeile muss leer, ein Kommentar, &quot;model&quot;, &quot;schema 1.1&quot; oder &quot;schema 1.0&quot;, &quot;type name&quot;, &quot;relations&quot;, &quot;define name: expression&quot; oder Teil eines Bedingungsblocks nach den Typen sein.            |
| English                | This line is not valid DSL: %line%. Each line must be blank, a comment, &quot;model&quot;, &quot;schema 1.1&quot; or &quot;schema 1.0&quot;, &quot;type name&quot;, &quot;relations&quot;, &quot;define name: expression&quot;, or part of a condition block after the types.                             |
| Spanish                | Esta línea no es DSL válido: %line%. Cada línea debe estar en blanco o ser un comentario, &quot;model&quot;, &quot;schema 1.1&quot; o &quot;schema 1.0&quot;, &quot;type name&quot;, &quot;relations&quot;, &quot;define name: expression&quot; o parte de un bloque de condición después de los tipos.   |
| French                 | Cette ligne n’est pas du DSL valide : %line%. Chaque ligne doit être vide, un commentaire, &quot;model&quot;, &quot;schema 1.1&quot; ou &quot;schema 1.0&quot;, &quot;type name&quot;, &quot;relations&quot;, &quot;define name: expression&quot; ou faire partie d’un bloc de condition après les types. |
| Italian                | Questa riga non è DSL valido: %line%. Ogni riga deve essere vuota, un commento, &quot;model&quot;, &quot;schema 1.1&quot; o &quot;schema 1.0&quot;, &quot;type name&quot;, &quot;relations&quot;, &quot;define name: expression&quot; o parte di un blocco di condizione dopo i tipi.                     |
| Japanese               | この行は有効な DSL ではありません: %line%。各行は空行、コメント、&quot;model&quot;、&quot;schema 1.1&quot; または &quot;schema 1.0&quot;、&quot;type name&quot;、&quot;relations&quot;、&quot;define name: expression&quot;、または型の後にある条件ブロックの一部でなければなりません。                   |
| Korean                 | 이 줄은 올바른 DSL이 아닙니다: %line%. 각 줄은 빈 줄, 주석, &quot;model&quot;, &quot;schema 1.1&quot; 또는 &quot;schema 1.0&quot;, &quot;type name&quot;, &quot;relations&quot;, &quot;define name: expression&quot; 중 하나이거나 타입 뒤에 오는 조건 블록의 일부여야 합니다.                            |
| Dutch                  | Deze regel is geen geldige DSL: %line%. Elke regel moet leeg zijn, of een opmerking, &quot;model&quot;, &quot;schema 1.1&quot; of &quot;schema 1.0&quot;, &quot;type name&quot;, &quot;relations&quot;, &quot;define name: expression&quot; of een deel van een voorwaardeblok na de typen.               |
| Portuguese (Brazilian) | Esta linha não é DSL válida: %line%. Cada linha deve estar em branco ou ser um comentário, &quot;model&quot;, &quot;schema 1.1&quot; ou &quot;schema 1.0&quot;, &quot;type name&quot;, &quot;relations&quot;, &quot;define name: expression&quot; ou parte de um bloco de condição depois dos tipos.      |
| Russian                | Эта строка не является допустимым DSL: %line%. Каждая строка должна быть пустой, комментарием, &quot;model&quot;, &quot;schema 1.1&quot; или &quot;schema 1.0&quot;, &quot;type name&quot;, &quot;relations&quot;, &quot;define name: expression&quot; или частью блока условия после типов.              |
| Swedish                | Den här raden är inte giltig DSL: %line%. Varje rad måste vara tom, en kommentar, &quot;model&quot;, &quot;schema 1.1&quot; eller &quot;schema 1.0&quot;, &quot;type name&quot;, &quot;relations&quot;, &quot;define name: expression&quot; eller en del av ett villkorsblock efter typerna.              |
| Turkish                | Bu satır geçerli bir DSL değil: %line%. Her satır boş, bir yorum, &quot;model&quot;, &quot;schema 1.1&quot; veya &quot;schema 1.0&quot;, &quot;type name&quot;, &quot;relations&quot;, &quot;define name: expression&quot; ya da türlerden sonra gelen bir koşul bloğunun parçası olmalıdır.              |
| Ukrainian              | Цей рядок не є допустимим DSL: %line%. Кожен рядок має бути порожнім, коментарем, &quot;model&quot;, &quot;schema 1.1&quot; або &quot;schema 1.0&quot;, &quot;type name&quot;, &quot;relations&quot;, &quot;define name: expression&quot; або частиною блоку умови після типів.                           |
| Chinese (Simplified)   | 此行不是有效的 DSL：%line%。每一行必须是空行、注释、&quot;model&quot;、&quot;schema 1.1&quot; 或 &quot;schema 1.0&quot;、&quot;type name&quot;、&quot;relations&quot;、&quot;define name: expression&quot;，或类型之后的条件块的一部分。                                                                  |

### `dsl.unrecognized_term`

| Locale                 | Translation                          |
| ---------------------- | ------------------------------------ |
| German                 | Unerkannter DSL-Begriff: %term%      |
| English                | Unrecognized DSL term: %term%        |
| Spanish                | Término DSL no reconocido: %term%    |
| French                 | Terme DSL non reconnu : %term%       |
| Italian                | Termine DSL non riconosciuto: %term% |
| Japanese               | 認識されないDSL用語です: %term%      |
| Korean                 | 인식되지 않은 DSL 용어: %term%       |
| Dutch                  | Onbekende DSL-term: %term%           |
| Portuguese (Brazilian) | Termo DSL não reconhecido: %term%    |
| Russian                | Нераспознанный термин DSL: %term%    |
| Swedish                | Okänd DSL-term: %term%               |
| Turkish                | Tanınmayan DSL terimi: %term%        |
| Ukrainian              | Нерозпізнаний термін DSL: %term%     |
| Chinese (Simplified)   | 无法识别的DSL术语：%term%            |

### `client.helper_client_missing`

| Locale                 | Translation                                                                                                                                 |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------------------------- |
| German                 | Kein Client zum Senden dieser Anfrage. Übergeben Sie $client an den Helper oder rufen Sie ihn innerhalb von context() mit einem Client auf. |
| English                | No client to send this request with. Pass $client to the helper, or call it inside context() with a client.                                 |
| Spanish                | No hay ningún cliente con el que enviar esta solicitud. Pase $client al helper o llámelo dentro de context() con un cliente.                |
| French                 | Aucun client pour envoyer cette requête. Passez $client au helper, ou appelez-le dans context() avec un client.                             |
| Italian                | Nessun client con cui inviare questa richiesta. Passa $client all&#039;helper, oppure chiamalo all&#039;interno di context() con un client. |
| Japanese               | このリクエストを送信するクライアントがありません。ヘルパーに $client を渡すか、クライアントを指定した context() の中で呼び出してください。  |
| Korean                 | 이 요청을 보낼 클라이언트가 없습니다. 헬퍼에 $client를 전달하거나, 클라이언트를 지정한 context() 안에서 호출하세요.                         |
| Dutch                  | Geen client om dit verzoek mee te verzenden. Geef $client door aan de helper, of roep hem aan binnen context() met een client.              |
| Portuguese (Brazilian) | Nenhum cliente para enviar esta requisição. Passe $client para o helper ou chame-o dentro de context() com um cliente.                      |
| Russian                | Нет клиента для отправки этого запроса. Передайте $client во вспомогательную функцию или вызовите её внутри context() с клиентом.           |
| Swedish                | Ingen klient att skicka den här förfrågan med. Skicka $client till hjälpfunktionen, eller anropa den inuti context() med en klient.         |
| Turkish                | Bu isteği gönderecek bir istemci yok. Yardımcı işleve $client iletin veya onu bir istemciyle context() içinde çağırın.                      |
| Ukrainian              | Немає клієнта для надсилання цього запиту. Передайте $client допоміжній функції або викличте її всередині context() з клієнтом.             |
| Chinese (Simplified)   | 没有可用于发送此请求的客户端。请将 $client 传给辅助函数，或在指定了客户端的 context() 中调用它。                                            |

### `validation.batch_check_empty`

| Locale                 | Translation                                                 |
| ---------------------- | ----------------------------------------------------------- |
| German                 | Batch-Check-Anfrage darf nicht leer sein                    |
| English                | Batch check request cannot be empty                         |
| Spanish                | La solicitud de verificación por lotes no puede estar vacía |
| French                 | La requête de vérification par lot ne peut pas être vide    |
| Italian                | La richiesta di controllo batch non può essere vuota        |
| Japanese               | バッチチェックリクエストを空にすることはできません          |
| Korean                 | 배치 확인 요청은 비어있을 수 없습니다                       |
| Dutch                  | Batchcontrole verzoek kan niet leeg zijn                    |
| Portuguese (Brazilian) | Requisição de verificação em lote não pode estar vazia      |
| Russian                | Запрос пакетной проверки не может быть пустым               |
| Swedish                | Batch-kontrollförfrågan kan inte vara tom                   |
| Turkish                | Toplu kontrol isteği boş olamaz                             |
| Ukrainian              | Запит пакетної перевірки не може бути порожнім              |
| Chinese (Simplified)   | 批量检查请求不能为空                                        |

### `validation.invalid_correlation_id`

| Locale                 | Translation                                                                                                  |
| ---------------------- | ------------------------------------------------------------------------------------------------------------ |
| German                 | Korrelations-ID &#039;%correlationId%&#039; ist ungültig. Muss dem Muster entsprechen: %pattern%             |
| English                | Correlation ID &quot;%correlationId%&quot; is invalid. Must match pattern: %pattern%                         |
| Spanish                | ID de correlación &quot;%correlationId%&quot; es inválido. Debe coincidir con el patrón: %pattern%           |
| French                 | L&#039;ID de corrélation &quot;%correlationId%&quot; est invalide. Doit correspondre au modèle : %pattern%   |
| Italian                | L&#039;ID di correlazione &quot;%correlationId%&quot; non è valido. Deve corrispondere al pattern: %pattern% |
| Japanese               | 相関ID「%correlationId%」は無効です。パターンと一致する必要があります: %pattern%                             |
| Korean                 | 상관관계 ID &quot;%correlationId%&quot;가 잘못되었습니다. 패턴과 일치해야 합니다: %pattern%                  |
| Dutch                  | Correlatie-ID &quot;%correlationId%&quot; is ongeldig. Moet overeenkomen met patroon: %pattern%              |
| Portuguese (Brazilian) | ID de correlação &quot;%correlationId%&quot; é inválido. Deve corresponder ao padrão: %pattern%              |
| Russian                | ID корреляции &quot;%correlationId%&quot; недопустим. Должен соответствовать шаблону: %pattern%              |
| Swedish                | Korrelations-ID &quot;%correlationId%&quot; är ogiltigt. Måste matcha mönster: %pattern%                     |
| Turkish                | Korelasyon ID &quot;%correlationId%&quot; geçersiz. Desene uymalı: %pattern%                                 |
| Ukrainian              | ID кореляції &quot;%correlationId%&quot; недійсний. Має відповідати шаблону: %pattern%                       |
| Chinese (Simplified)   | 关联ID&quot;%correlationId%&quot;无效。必须匹配模式：%pattern%                                               |

### `validation.duplicate_correlation_id`

| Locale                 | Translation                                                                                                                                                                      |
| ---------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| German                 | Korrelations-ID &#039;%correlationId%&#039; wird in einem Batch von zwei verschiedenen Prüfungen verwendet. Geben Sie jeder Prüfung eine eigene Korrelations-ID.                 |
| English                | Correlation ID &quot;%correlationId%&quot; is used by two different checks in one batch. Give each check its own correlation ID.                                                 |
| Spanish                | El ID de correlación &quot;%correlationId%&quot; lo usan dos verificaciones distintas en un mismo lote. Asigna a cada verificación su propio ID de correlación.                  |
| French                 | L&#039;ID de corrélation &quot;%correlationId%&quot; est utilisé par deux vérifications différentes dans un même lot. Donnez à chaque vérification son propre ID de corrélation. |
| Italian                | L&#039;ID di correlazione &quot;%correlationId%&quot; è usato da due controlli diversi nello stesso batch. Assegna a ogni controllo un proprio ID di correlazione.               |
| Japanese               | 相関ID「%correlationId%」が1つのバッチ内の2つの異なるチェックで使用されています。チェックごとに個別の相関IDを指定してください。                                                  |
| Korean                 | 상관관계 ID &quot;%correlationId%&quot;가 한 배치의 서로 다른 두 확인에 사용되었습니다. 각 확인에 고유한 상관관계 ID를 지정하세요.                                               |
| Dutch                  | Correlatie-ID &quot;%correlationId%&quot; wordt in één batch door twee verschillende controles gebruikt. Geef elke controle een eigen correlatie-ID.                             |
| Portuguese (Brazilian) | O ID de correlação &quot;%correlationId%&quot; é usado por duas verificações diferentes no mesmo lote. Dê a cada verificação seu próprio ID de correlação.                       |
| Russian                | ID корреляции &quot;%correlationId%&quot; используется двумя разными проверками в одном пакете. Задайте каждой проверке собственный ID корреляции.                               |
| Swedish                | Korrelations-ID &quot;%correlationId%&quot; används av två olika kontroller i samma batch. Ge varje kontroll ett eget korrelations-ID.                                           |
| Turkish                | Korelasyon ID &quot;%correlationId%&quot; bir toplu istekte iki farklı kontrol tarafından kullanılıyor. Her kontrol için ayrı bir korelasyon ID kullanın.                        |
| Ukrainian              | ID кореляції &quot;%correlationId%&quot; використовується двома різними перевірками в одному пакеті. Призначте кожній перевірці власний ID кореляції.                            |
| Chinese (Simplified)   | 关联ID&quot;%correlationId%&quot;被同一批次中的两个不同检查使用。请为每个检查指定各自的关联ID。                                                                                  |

### `auth.jwt.invalid_audience`

| Locale                 | Translation                                                               |
| ---------------------- | ------------------------------------------------------------------------- |
| German                 | JWT-Token-Zielgruppe stimmt nicht mit erwarteter Zielgruppe überein       |
| English                | JWT token audience does not match expected audience                       |
| Spanish                | La audiencia del token JWT no coincide con la audiencia esperada          |
| French                 | L&#039;audience du jeton JWT ne correspond pas à l&#039;audience attendue |
| Italian                | L&#039;audience del token JWT non corrisponde all&#039;audience atteso    |
| Japanese               | JWTトークンの対象者が期待される対象者と一致しません                       |
| Korean                 | JWT 토큰 대상이 예상 대상과 일치하지 않습니다                             |
| Dutch                  | JWT-token doelgroep komt niet overeen met verwachte doelgroep             |
| Portuguese (Brazilian) | Audiência do token JWT não corresponde à audiência esperada               |
| Russian                | Аудитория JWT токена не соответствует ожидаемой аудитории                 |
| Swedish                | JWT-tokens målgrupp matchar inte förväntad målgrupp                       |
| Turkish                | JWT token hedef kitlesi beklenen hedef kitle ile eşleşmiyor               |
| Ukrainian              | Аудиторія JWT токена не відповідає очікуваній аудиторії                   |
| Chinese (Simplified)   | JWT令牌受众与期望受众不匹配                                               |

### `auth.jwt.invalid_format`

| Locale                 | Translation                    |
| ---------------------- | ------------------------------ |
| German                 | Ungültiges JWT-Token-Format    |
| English                | Invalid JWT token format       |
| Spanish                | Formato de token JWT inválido  |
| French                 | Format de jeton JWT invalide   |
| Italian                | Formato token JWT non valido   |
| Japanese               | 無効なJWTトークン形式です      |
| Korean                 | 잘못된 JWT 토큰 형식           |
| Dutch                  | Ongeldig JWT-tokenformaat      |
| Portuguese (Brazilian) | Formato de token JWT inválido  |
| Russian                | Недопустимый формат JWT токена |
| Swedish                | Ogiltigt JWT-tokenformat       |
| Turkish                | Geçersiz JWT token formatı     |
| Ukrainian              | Недійсний формат JWT токена    |
| Chinese (Simplified)   | 无效的JWT令牌格式              |

### `auth.jwt.invalid_header`

| Locale                 | Translation                |
| ---------------------- | -------------------------- |
| German                 | Ungültiger JWT-Header      |
| English                | Invalid JWT header         |
| Spanish                | Encabezado JWT inválido    |
| French                 | En-tête JWT invalide       |
| Italian                | Header JWT non valido      |
| Japanese               | 無効なJWTヘッダーです      |
| Korean                 | 잘못된 JWT 헤더            |
| Dutch                  | Ongeldige JWT-header       |
| Portuguese (Brazilian) | Cabeçalho JWT inválido     |
| Russian                | Недопустимый заголовок JWT |
| Swedish                | Ogiltig JWT-header         |
| Turkish                | Geçersiz JWT başlığı       |
| Ukrainian              | Недійсний заголовок JWT    |
| Chinese (Simplified)   | 无效的JWT标头              |

### `auth.jwt.invalid_issuer`

| Locale                 | Translation                                                              |
| ---------------------- | ------------------------------------------------------------------------ |
| German                 | JWT-Token-Aussteller stimmt nicht mit erwartetem Aussteller überein      |
| English                | JWT token issuer does not match expected issuer                          |
| Spanish                | El emisor del token JWT no coincide con el emisor esperado               |
| French                 | L&#039;émetteur du jeton JWT ne correspond pas à l&#039;émetteur attendu |
| Italian                | L&#039;emittente del token JWT non corrisponde all&#039;emittente atteso |
| Japanese               | JWTトークンの発行者が期待される発行者と一致しません                      |
| Korean                 | JWT 토큰 발급자가 예상 발급자와 일치하지 않습니다                        |
| Dutch                  | JWT-token uitgever komt niet overeen met verwachte uitgever              |
| Portuguese (Brazilian) | Emissor do token JWT não corresponde ao emissor esperado                 |
| Russian                | Издатель JWT токена не соответствует ожидаемому издателю                 |
| Swedish                | JWT-tokens utgivare matchar inte förväntad utgivare                      |
| Turkish                | JWT token veren beklenen veren ile eşleşmiyor                            |
| Ukrainian              | Видавець JWT токена не відповідає очікуваному видавцю                    |
| Chinese (Simplified)   | JWT令牌颁发者与期望颁发者不匹配                                          |

### `auth.jwt.invalid_payload`

| Locale                 | Translation                        |
| ---------------------- | ---------------------------------- |
| German                 | Ungültige JWT-Nutzlast             |
| English                | Invalid JWT payload                |
| Spanish                | Carga útil JWT inválida            |
| French                 | Charge utile JWT invalide          |
| Italian                | Payload JWT non valido             |
| Japanese               | 無効なJWTペイロードです            |
| Korean                 | 잘못된 JWT 페이로드                |
| Dutch                  | Ongeldige JWT-payload              |
| Portuguese (Brazilian) | Payload JWT inválido               |
| Russian                | Недопустимая полезная нагрузка JWT |
| Swedish                | Ogiltig JWT-payload                |
| Turkish                | Geçersiz JWT yükü                  |
| Ukrainian              | Недійсне корисне навантаження JWT  |
| Chinese (Simplified)   | 无效的JWT有效负载                  |

### `auth.jwt.missing_required_claims`

| Locale                 | Translation                              |
| ---------------------- | ---------------------------------------- |
| German                 | Erforderliche JWT-Claims fehlen          |
| English                | Missing required JWT claims              |
| Spanish                | Faltan claims requeridos en el JWT       |
| French                 | Revendications JWT requises manquantes   |
| Italian                | Claims JWT obbligatori mancanti          |
| Japanese               | 必要なJWTクレームがありません            |
| Korean                 | 필수 JWT 클레임이 누락되었습니다         |
| Dutch                  | Ontbrekende vereiste JWT-claims          |
| Portuguese (Brazilian) | Claims JWT obrigatórios faltando         |
| Russian                | Отсутствуют обязательные утверждения JWT |
| Swedish                | Saknade obligatoriska JWT-anspråk        |
| Turkish                | Gerekli JWT talepleri eksik              |
| Ukrainian              | Відсутні обов&#039;язкові твердження JWT |
| Chinese (Simplified)   | 缺少必需的JWT声明                        |

### `auth.jwt.token_expired`

| Locale                 | Translation                       |
| ---------------------- | --------------------------------- |
| German                 | JWT-Token ist abgelaufen          |
| English                | JWT token has expired             |
| Spanish                | El token JWT ha expirado          |
| French                 | Le jeton JWT a expiré             |
| Italian                | Il token JWT è scaduto            |
| Japanese               | JWTトークンの有効期限が切れました |
| Korean                 | JWT 토큰이 만료되었습니다         |
| Dutch                  | JWT-token is verlopen             |
| Portuguese (Brazilian) | Token JWT expirou                 |
| Russian                | JWT токен истек                   |
| Swedish                | JWT-token har gått ut             |
| Turkish                | JWT token süresi doldu            |
| Ukrainian              | JWT токен закінчився              |
| Chinese (Simplified)   | JWT令牌已过期                     |

### `auth.jwt.token_not_yet_valid`

| Locale                 | Translation                               |
| ---------------------- | ----------------------------------------- |
| German                 | JWT-Token ist noch nicht gültig           |
| English                | JWT token is not yet valid                |
| Spanish                | El token JWT aún no es válido             |
| French                 | Le jeton JWT n&#039;est pas encore valide |
| Italian                | Il token JWT non è ancora valido          |
| Japanese               | JWTトークンはまだ有効ではありません       |
| Korean                 | JWT 토큰이 아직 유효하지 않습니다         |
| Dutch                  | JWT-token is nog niet geldig              |
| Portuguese (Brazilian) | Token JWT ainda não é válido              |
| Russian                | JWT токен еще не действителен             |
| Swedish                | JWT-token är inte giltigt ännu            |
| Turkish                | JWT token henüz geçerli değil             |
| Ukrainian              | JWT токен ще не дійсний                   |
| Chinese (Simplified)   | JWT令牌尚未生效                           |

### `model.condition_parameter_name_required`

| Locale                 | Translation                                                                                                                                                                               |
| ---------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| German                 | Ein Bedingungsparameter braucht einen Namen. Verwenden Sie die Parameternamen als Schlüssel des Arrays, zum Beispiel [&#039;region&#039; =&gt; new ConditionParameter(TypeName::STRING)]. |
| English                | A condition parameter needs a name. Key the array by parameter name, for example [&#039;region&#039; =&gt; new ConditionParameter(TypeName::STRING)].                                     |
| Spanish                | Un parámetro de condición necesita un nombre. Usa los nombres de los parámetros como claves del array, por ejemplo [&#039;region&#039; =&gt; new ConditionParameter(TypeName::STRING)].   |
| French                 | Un paramètre de condition doit avoir un nom. Utilisez les noms des paramètres comme clés du tableau, par exemple [&#039;region&#039; =&gt; new ConditionParameter(TypeName::STRING)].     |
| Italian                | Un parametro di condizione deve avere un nome. Usa i nomi dei parametri come chiavi dell&#039;array, ad esempio [&#039;region&#039; =&gt; new ConditionParameter(TypeName::STRING)].      |
| Japanese               | 条件パラメータには名前が必要です。配列のキーにパラメータ名を使用してください。例: [&#039;region&#039; =&gt; new ConditionParameter(TypeName::STRING)]                                     |
| Korean                 | 조건 매개변수에는 이름이 필요합니다. 배열의 키로 매개변수 이름을 사용하세요. 예: [&#039;region&#039; =&gt; new ConditionParameter(TypeName::STRING)]                                      |
| Dutch                  | Een conditieparameter heeft een naam nodig. Gebruik de parameternamen als sleutels van de array, bijvoorbeeld [&#039;region&#039; =&gt; new ConditionParameter(TypeName::STRING)].        |
| Portuguese (Brazilian) | Um parâmetro de condição precisa de um nome. Use os nomes dos parâmetros como chaves do array, por exemplo [&#039;region&#039; =&gt; new ConditionParameter(TypeName::STRING)].           |
| Russian                | Параметру условия нужно имя. Используйте имена параметров как ключи массива, например [&#039;region&#039; =&gt; new ConditionParameter(TypeName::STRING)].                                |
| Swedish                | En villkorsparameter behöver ett namn. Använd parameternamnen som nycklar i arrayen, till exempel [&#039;region&#039; =&gt; new ConditionParameter(TypeName::STRING)].                    |
| Turkish                | Bir koşul parametresinin adı olmalıdır. Dizinin anahtarı olarak parametre adlarını kullanın, örneğin [&#039;region&#039; =&gt; new ConditionParameter(TypeName::STRING)].                 |
| Ukrainian              | Параметру умови потрібне ім&#039;я. Використовуйте імена параметрів як ключі масиву, наприклад [&#039;region&#039; =&gt; new ConditionParameter(TypeName::STRING)].                       |
| Chinese (Simplified)   | 条件参数需要一个名称。请使用参数名作为数组的键，例如 [&#039;region&#039; =&gt; new ConditionParameter(TypeName::STRING)]。                                                                |

### `model.duplicate_condition`

| Locale                 | Translation                                                                  |
| ---------------------- | ---------------------------------------------------------------------------- |
| German                 | Ein Modell kann die Bedingung %condition% nicht mehr als einmal definieren.  |
| English                | A model cannot define the condition %condition% more than once.              |
| Spanish                | Un modelo no puede definir la condición %condition% más de una vez.          |
| French                 | Un modèle ne peut pas définir la condition %condition% plus d&#039;une fois. |
| Italian                | Un modello non può definire la condizione %condition% più di una volta.      |
| Japanese               | モデルは条件 %condition% を複数回定義できません。                            |
| Korean                 | 모델은 조건 %condition%을(를) 두 번 이상 정의할 수 없습니다.                 |
| Dutch                  | Een model kan de conditie %condition% niet meer dan één keer definiëren.     |
| Portuguese (Brazilian) | Um modelo não pode definir a condição %condition% mais de uma vez.           |
| Russian                | Модель не может определять условие %condition% более одного раза.            |
| Swedish                | En modell kan inte definiera villkoret %condition% mer än en gång.           |
| Turkish                | Bir model %condition% koşulunu birden fazla kez tanımlayamaz.                |
| Ukrainian              | Модель не може визначати умову %condition% більше одного разу.               |
| Chinese (Simplified)   | 模型不能多次定义条件 %condition%。                                           |

### `model.duplicate_type`

| Locale                 | Translation                                          |
| ---------------------- | ---------------------------------------------------- |
| German                 | Doppelte Typdefinition gefunden: %type%              |
| English                | Duplicate type definition found: %type%              |
| Spanish                | Se encontró una definición de tipo duplicada: %type% |
| French                 | Définition de type dupliquée trouvée : %type%        |
| Italian                | Definizione di tipo duplicata trovata: %type%        |
| Japanese               | 重複するタイプ定義が見つかりました: %type%           |
| Korean                 | 중복된 타입 정의를 발견했습니다: %type%              |
| Dutch                  | Dubbele typedefinitie gevonden: %type%               |
| Portuguese (Brazilian) | Definição de tipo duplicada encontrada: %type%       |
| Russian                | Найдено дублирующееся определение типа: %type%       |
| Swedish                | Dubblerad typdefinition hittades: %type%             |
| Turkish                | Yinelenen tür tanımı bulundu: %type%                 |
| Ukrainian              | Знайдено дублікат визначення типу: %type%            |
| Chinese (Simplified)   | 发现重复的类型定义：%type%                           |

### `model.invalid_identifier_format`

| Locale                 | Translation                                                                                                              |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------ |
| German                 | Ungültiges Bezeichnerformat: Bezeichner dürfen keine Leerzeichen enthalten. Gefunden in %identifier%                     |
| English                | Invalid identifier format: identifiers cannot contain whitespace. Found in %identifier%                                  |
| Spanish                | Formato de identificador inválido: los identificadores no pueden contener espacios en blanco. Encontrado en %identifier% |
| French                 | Format d&#039;identifiant invalide : les identifiants ne peuvent pas contenir d&#039;espaces. Trouvé dans %identifier%   |
| Italian                | Formato identificatore non valido: gli identificatori non possono contenere spazi. Trovato in %identifier%               |
| Japanese               | 無効な識別子形式です: 識別子に空白文字を含めることはできません。%identifier%で見つかりました                             |
| Korean                 | 잘못된 식별자 형식: 식별자에는 공백이 포함될 수 없습니다. %identifier%에서 발견되었습니다                                |
| Dutch                  | Ongeldig identificatieformaat: identificaties kunnen geen witruimte bevatten. Gevonden in %identifier%                   |
| Portuguese (Brazilian) | Formato de identificador inválido: identificadores não podem conter espaços em branco. Encontrado em %identifier%        |
| Russian                | Недопустимый формат идентификатора: идентификаторы не могут содержать пробелы. Найдено в %identifier%                    |
| Swedish                | Ogiltigt identifierarformat: identifierare kan inte innehålla mellanslag. Hittades i %identifier%                        |
| Turkish                | Geçersiz tanımlayıcı formatı: tanımlayıcılar boşluk içeremez. %identifier% içinde bulundu                                |
| Ukrainian              | Недійсний формат ідентифікатора: ідентифікатори не можуть містити пробіли. Знайдено в %identifier%                       |
| Chinese (Simplified)   | 无效的标识符格式：标识符不能包含空白字符。在%identifier%中发现                                                           |

### `model.invalid_tuple_key`

| Locale                 | Translation                                                  |
| ---------------------- | ------------------------------------------------------------ |
| German                 | Ungültiger tuple_key für Assertion::fromArray bereitgestellt |
| English                | Invalid tuple_key provided to Assertion::fromArray           |
| Spanish                | tuple_key inválido proporcionado a Assertion::fromArray      |
| French                 | tuple_key invalide fourni à Assertion::fromArray             |
| Italian                | tuple_key non valido fornito ad Assertion::fromArray         |
| Japanese               | Assertion::fromArrayに無効なtuple_keyが提供されました        |
| Korean                 | Assertion::fromArray에 잘못된 tuple_key가 제공되었습니다     |
| Dutch                  | Ongeldige tuple_key verstrekt aan Assertion::fromArray       |
| Portuguese (Brazilian) | tuple_key inválido fornecido para Assertion::fromArray       |
| Russian                | Недопустимый tuple_key предоставлен для Assertion::fromArray |
| Swedish                | Ogiltig tuple_key tillhandahållen till Assertion::fromArray  |
| Turkish                | Assertion::fromArray için geçersiz tuple_key sağlandı        |
| Ukrainian              | Недійсний tuple_key надано для Assertion::fromArray          |
| Chinese (Simplified)   | 提供给Assertion::fromArray的tuple_key无效                    |

### `model.leaf_missing_content`

| Locale                 | Translation                                                                                    |
| ---------------------- | ---------------------------------------------------------------------------------------------- |
| German                 | Blatt muss mindestens eines von users, computed oder tupleToUserset enthalten                  |
| English                | Leaf must contain at least one of users, computed or tupleToUserset                            |
| Spanish                | Leaf debe contener al menos uno de: users, computed o tupleToUserset                           |
| French                 | Leaf doit contenir au moins un des éléments suivants : users, computed ou tupleToUserset       |
| Italian                | Leaf deve contenere almeno uno tra users, computed o tupleToUserset                            |
| Japanese               | LeafにはusersまたはcomputedまたはtupleToUsersetのうち少なくとも1つが含まれている必要があります |
| Korean                 | Leaf는 users, computed 또는 tupleToUserset 중 적어도 하나를 포함해야 합니다                    |
| Dutch                  | Leaf moet ten minste één van users, computed of tupleToUserset bevatten                        |
| Portuguese (Brazilian) | Leaf deve conter pelo menos um de users, computed ou tupleToUserset                            |
| Russian                | Leaf должен содержать хотя бы одно из users, computed или tupleToUserset                       |
| Swedish                | Leaf måste innehålla minst en av users, computed eller tupleToUserset                          |
| Turkish                | Leaf en az bir users, computed veya tupleToUserset içermelidir                                 |
| Ukrainian              | Leaf має містити принаймні одне з users, computed або tupleToUserset                           |
| Chinese (Simplified)   | Leaf必须包含users、computed或tupleToUserset中的至少一个                                        |

### `model.no_models_in_store`

| Locale                 | Translation                                                        |
| ---------------------- | ------------------------------------------------------------------ |
| German                 | Keine Autorisierungsmodelle in Store %store_id% gefunden           |
| English                | No authorization models found in store %store_id%                  |
| Spanish                | No se encontraron modelos de autorización en el almacén %store_id% |
| French                 | Aucun modèle d&#039;autorisation trouvé dans le magasin %store_id% |
| Italian                | Nessun modello di autorizzazione trovato nello store %store_id%    |
| Japanese               | ストア%store_id%に認可モデルが見つかりません                       |
| Korean                 | 스토어 %store_id%에서 인증 모델을 찾을 수 없습니다                 |
| Dutch                  | Geen autorisatiemodellen gevonden in store %store_id%              |
| Portuguese (Brazilian) | Nenhum modelo de autorização encontrado no store %store_id%        |
| Russian                | Модели авторизации не найдены в хранилище %store_id%               |
| Swedish                | Inga auktorisationsmodeller hittades i butik %store_id%            |
| Turkish                | %store_id% mağazasında yetkilendirme modeli bulunamadı             |
| Ukrainian              | Моделі авторизації не знайдені у сховищі %store_id%                |
| Chinese (Simplified)   | 在存储%store_id%中未找到授权模型                                   |

### `model.source_info_file_empty`

| Locale                 | Translation                                   |
| ---------------------- | --------------------------------------------- |
| German                 | SourceInfo::$file darf nicht leer sein.       |
| English                | SourceInfo::$file cannot be empty.            |
| Spanish                | SourceInfo::$file no puede estar vacío.       |
| French                 | SourceInfo::$file ne peut pas être vide.      |
| Italian                | SourceInfo::$file non può essere vuoto.       |
| Japanese               | SourceInfo::$fileを空にすることはできません。 |
| Korean                 | SourceInfo::$file은 비어있을 수 없습니다.     |
| Dutch                  | SourceInfo::$file kan niet leeg zijn.         |
| Portuguese (Brazilian) | SourceInfo::$file não pode estar vazio.       |
| Russian                | SourceInfo::$file не может быть пустым.       |
| Swedish                | SourceInfo::$file kan inte vara tom.          |
| Turkish                | SourceInfo::$file boş olamaz.                 |
| Ukrainian              | SourceInfo::$file не може бути порожнім.      |
| Chinese (Simplified)   | SourceInfo::$file不能为空。                   |

### `model.store_mismatch`

| Locale                 | Translation                                                                 |
| ---------------------- | --------------------------------------------------------------------------- |
| German                 | Dieser Service arbeitet mit Store %expected%, nicht mit %actual%            |
| English                | This service works with store %expected%, not %actual%                      |
| Spanish                | Este servicio trabaja con el almacén %expected%, no con %actual%            |
| French                 | Ce service fonctionne avec le magasin %expected%, pas avec %actual%         |
| Italian                | Questo servizio funziona con lo store %expected%, non con %actual%          |
| Japanese               | このサービスはストア%expected%を扱います。%actual%ではありません            |
| Korean                 | 이 서비스는 스토어 %expected%에서 작동하며 %actual%에서는 작동하지 않습니다 |
| Dutch                  | Deze service werkt met store %expected%, niet met %actual%                  |
| Portuguese (Brazilian) | Este serviço trabalha com o store %expected%, não com %actual%              |
| Russian                | Этот сервис работает с хранилищем %expected%, а не с %actual%               |
| Swedish                | Den här tjänsten arbetar med butik %expected%, inte med %actual%            |
| Turkish                | Bu hizmet %expected% mağazasıyla çalışır, %actual% ile değil                |
| Ukrainian              | Цей сервіс працює зі сховищем %expected%, а не з %actual%                   |
| Chinese (Simplified)   | 此服务使用存储%expected%，而不是%actual%                                    |

### `model.type_definitions_empty`

| Locale                 | Translation                                       |
| ---------------------- | ------------------------------------------------- |
| German                 | Typdefinitionen dürfen nicht leer sein            |
| English                | Type definitions cannot be empty                  |
| Spanish                | Las definiciones de tipo no pueden estar vacías   |
| French                 | Les définitions de type ne peuvent pas être vides |
| Italian                | Le definizioni di tipo non possono essere vuote   |
| Japanese               | タイプ定義を空にすることはできません              |
| Korean                 | 타입 정의는 비어있을 수 없습니다                  |
| Dutch                  | Typedefinities kunnen niet leeg zijn              |
| Portuguese (Brazilian) | Definições de tipo não podem estar vazias         |
| Russian                | Определения типов не могут быть пустыми           |
| Swedish                | Typdefinitioner kan inte vara tomma               |
| Turkish                | Tür tanımları boş olamaz                          |
| Ukrainian              | Визначення типів не можуть бути порожніми         |
| Chinese (Simplified)   | 类型定义不能为空                                  |

### `model.typed_wildcard_type_empty`

| Locale                 | Translation                                      |
| ---------------------- | ------------------------------------------------ |
| German                 | TypedWildcard::$type darf nicht leer sein.       |
| English                | TypedWildcard::$type cannot be empty.            |
| Spanish                | TypedWildcard::$type no puede estar vacío.       |
| French                 | TypedWildcard::$type ne peut pas être vide.      |
| Italian                | TypedWildcard::$type non può essere vuoto.       |
| Japanese               | TypedWildcard::$typeを空にすることはできません。 |
| Korean                 | TypedWildcard::$type은 비어있을 수 없습니다.     |
| Dutch                  | TypedWildcard::$type kan niet leeg zijn.         |
| Portuguese (Brazilian) | TypedWildcard::$type não pode estar vazio.       |
| Russian                | TypedWildcard::$type не может быть пустым.       |
| Swedish                | TypedWildcard::$type kan inte vara tom.          |
| Turkish                | TypedWildcard::$type boş olamaz.                 |
| Ukrainian              | TypedWildcard::$type не може бути порожнім.      |
| Chinese (Simplified)   | TypedWildcard::$type不能为空。                   |

### `network.continuation_token_repeated`

| Locale                 | Translation                                                                                                                                  |
| ---------------------- | -------------------------------------------------------------------------------------------------------------------------------------------- |
| German                 | Der Server hat ein Fortsetzungstoken zurückgegeben, das er bereits zurückgegeben hatte, daher kann die Auflistung nicht abgeschlossen werden |
| English                | The server returned a continuation token it had already returned, so the listing cannot finish                                               |
| Spanish                | El servidor devolvió un token de continuación que ya había devuelto, por lo que el listado no puede terminar                                 |
| French                 | Le serveur a renvoyé un jeton de continuation qu&#039;il avait déjà renvoyé, la liste ne peut donc pas se terminer                           |
| Italian                | Il server ha restituito un token di continuazione che aveva già restituito, quindi l&#039;elenco non può essere completato                   |
| Japanese               | サーバーが既に返した継続トークンを再び返したため、一覧を完了できません                                                                       |
| Korean                 | 서버가 이미 반환한 연속 토큰을 다시 반환했으므로 목록을 완료할 수 없습니다                                                                   |
| Dutch                  | De server gaf een vervolgtoken terug dat hij al eerder had teruggegeven, waardoor de lijst niet kan worden voltooid                          |
| Portuguese (Brazilian) | O servidor retornou um token de continuação que já havia retornado, portanto a listagem não pode ser concluída                               |
| Russian                | Сервер вернул токен продолжения, который уже возвращал ранее, поэтому список не может быть завершён                                          |
| Swedish                | Servern returnerade en fortsättningstoken som den redan hade returnerat, så listningen kan inte slutföras                                    |
| Turkish                | Sunucu daha önce döndürdüğü bir devam tokenini yeniden döndürdü, bu nedenle listeleme tamamlanamıyor                                         |
| Ukrainian              | Сервер повернув токен продовження, який уже повертав раніше, тому список не може бути завершено                                              |
| Chinese (Simplified)   | 服务器返回了一个之前已返回过的继续令牌，因此无法完成列表                                                                                     |

### `network.error`

| Locale                 | Translation                   |
| ---------------------- | ----------------------------- |
| German                 | Netzwerkfehler: %message%     |
| English                | Network error: %message%      |
| Spanish                | Error de red: %message%       |
| French                 | Erreur réseau : %message%     |
| Italian                | Errore di rete: %message%     |
| Japanese               | ネットワークエラー: %message% |
| Korean                 | 네트워크 오류: %message%      |
| Dutch                  | Netwerkfout: %message%        |
| Portuguese (Brazilian) | Erro de rede: %message%       |
| Russian                | Сетевая ошибка: %message%     |
| Swedish                | Nätverksfel: %message%        |
| Turkish                | Ağ hatası: %message%          |
| Ukrainian              | Мережева помилка: %message%   |
| Chinese (Simplified)   | 网络错误：%message%           |

### `exception.network.conflict`

| Locale                 | Translation                                                             |
| ---------------------- | ----------------------------------------------------------------------- |
| German                 | Konflikt (409): Die Anfrage steht im Konflikt mit dem aktuellen Zustand |
| English                | Conflict (409): The request conflicts with the current state            |
| Spanish                | Conflicto (409): La solicitud entra en conflicto con el estado actual   |
| French                 | Conflit (409) : La requête entre en conflit avec l&#039;état actuel     |
| Italian                | Conflitto (409): La richiesta è in conflitto con lo stato attuale       |
| Japanese               | 競合 (409): リクエストが現在の状態と競合しています                      |
| Korean                 | 충돌 (409): 요청이 현재 상태와 충돌합니다                               |
| Dutch                  | Conflict (409): Het verzoek conflicteert met de huidige staat           |
| Portuguese (Brazilian) | Conflito (409): A requisição conflita com o estado atual                |
| Russian                | Конфликт (409): Запрос конфликтует с текущим состоянием                 |
| Swedish                | Konflikt (409): Begäran står i konflikt med nuvarande tillstånd         |
| Turkish                | Çakışma (409): İstek mevcut durumla çakışıyor                           |
| Ukrainian              | Конфлікт (409): Запит конфліктує з поточним станом                      |
| Chinese (Simplified)   | 冲突(409)：请求与当前状态冲突                                           |

### `exception.network.forbidden`

| Locale                 | Translation                                                       |
| ---------------------- | ----------------------------------------------------------------- |
| German                 | Verboten (403): Zugriff auf die angeforderte Ressource verweigert |
| English                | Forbidden (403): Access denied to the requested resource          |
| Spanish                | Prohibido (403): Acceso denegado al recurso solicitado            |
| French                 | Interdit (403) : Accès refusé à la ressource demandée             |
| Italian                | Vietato (403): Accesso negato alla risorsa richiesta              |
| Japanese               | 禁止 (403): 要求されたリソースへのアクセスが拒否されました        |
| Korean                 | 금지됨 (403): 요청된 리소스에 대한 액세스가 거부되었습니다        |
| Dutch                  | Verboden (403): Toegang geweigerd tot de gevraagde bron           |
| Portuguese (Brazilian) | Proibido (403): Acesso negado ao recurso solicitado               |
| Russian                | Запрещено (403): Доступ к запрашиваемому ресурсу запрещен         |
| Swedish                | Förbjuden (403): Åtkomst nekad till begärd resurs                 |
| Turkish                | Yasak (403): İstenen kaynağa erişim reddedildi                    |
| Ukrainian              | Заборонено (403): Доступ до запитуваного ресурсу заборонений      |
| Chinese (Simplified)   | 禁止(403)：拒绝访问请求的资源                                     |

### `exception.network.invalid`

| Locale                 | Translation                                           |
| ---------------------- | ----------------------------------------------------- |
| German                 | Ungültige Anfrage (400): Die Anfrage ist ungültig     |
| English                | Bad Request (400): The request is invalid             |
| Spanish                | Solicitud incorrecta (400): La solicitud no es válida |
| French                 | Requête incorrecte (400) : La requête est invalide    |
| Italian                | Richiesta non valida (400): La richiesta non è valida |
| Japanese               | 無効なリクエスト (400): リクエストが無効です          |
| Korean                 | 잘못된 요청 (400): 요청이 잘못되었습니다              |
| Dutch                  | Slecht Verzoek (400): Het verzoek is ongeldig         |
| Portuguese (Brazilian) | Requisição Inválida (400): A requisição é inválida    |
| Russian                | Неверный запрос (400): Запрос недействителен          |
| Swedish                | Dålig begäran (400): Begäran är ogiltig               |
| Turkish                | Hatalı İstek (400): İstek geçersiz                    |
| Ukrainian              | Невірний запит (400): Запит недійсний                 |
| Chinese (Simplified)   | 错误请求(400)：请求无效                               |

### `exception.network.request`

| Locale                 | Translation                                                            |
| ---------------------- | ---------------------------------------------------------------------- |
| German                 | Anfrage fehlgeschlagen: HTTP-Anfrage konnte nicht abgeschlossen werden |
| English                | Request failed: Unable to complete the HTTP request                    |
| Spanish                | Solicitud fallida: No se pudo completar la solicitud HTTP              |
| French                 | Échec de la requête : Impossible de terminer la requête HTTP           |
| Italian                | Richiesta fallita: Impossibile completare la richiesta HTTP            |
| Japanese               | リクエスト失敗: HTTPリクエストを完了できませんでした                   |
| Korean                 | 요청 실패: HTTP 요청을 완료할 수 없습니다                              |
| Dutch                  | Verzoek mislukt: Kan het HTTP-verzoek niet voltooien                   |
| Portuguese (Brazilian) | Requisição falhou: Não foi possível completar a requisição HTTP        |
| Russian                | Запрос не удался: Невозможно выполнить HTTP запрос                     |
| Swedish                | Begäran misslyckades: Kunde inte slutföra HTTP-begäran                 |
| Turkish                | İstek başarısız: HTTP isteği tamamlanamadı                             |
| Ukrainian              | Запит не вдався: Неможливо завершити HTTP запит                        |
| Chinese (Simplified)   | 请求失败：无法完成HTTP请求                                             |

### `exception.network.server`

| Locale                 | Translation                                                           |
| ---------------------- | --------------------------------------------------------------------- |
| German                 | Interner Serverfehler (500): Der Server ist auf einen Fehler gestoßen |
| English                | Internal Server Error (500): The server encountered an error          |
| Spanish                | Error interno del servidor (500): El servidor encontró un error       |
| French                 | Erreur interne du serveur (500) : Le serveur a rencontré une erreur   |
| Italian                | Errore interno del server (500): Il server ha incontrato un errore    |
| Japanese               | 内部サーバーエラー (500): サーバーでエラーが発生しました              |
| Korean                 | 내부 서버 오류 (500): 서버에서 오류가 발생했습니다                    |
| Dutch                  | Interne Serverfout (500): De server ondervond een fout                |
| Portuguese (Brazilian) | Erro Interno do Servidor (500): O servidor encontrou um erro          |
| Russian                | Внутренняя ошибка сервера (500): На сервере произошла ошибка          |
| Swedish                | Internt serverfel (500): Servern stötte på ett fel                    |
| Turkish                | İç Sunucu Hatası (500): Sunucuda hata oluştu                          |
| Ukrainian              | Внутрішня помилка сервера (500): На сервері сталася помилка           |
| Chinese (Simplified)   | 内部服务器错误(500)：服务器遇到错误                                   |

### `exception.network.timeout`

| Locale                 | Translation                                                                    |
| ---------------------- | ------------------------------------------------------------------------------ |
| German                 | Nicht verarbeitbare Entität (422): Die Anfrage konnte nicht verarbeitet werden |
| English                | Unprocessable Entity (422): The request could not be processed                 |
| Spanish                | Entidad no procesable (422): No se pudo procesar la solicitud                  |
| French                 | Entité non traitable (422) : La requête n&#039;a pas pu être traitée           |
| Italian                | Entità non processabile (422): La richiesta non può essere processata          |
| Japanese               | 処理不可能エンティティ (422): リクエストを処理できませんでした                 |
| Korean                 | 처리할 수 없는 엔티티 (422): 요청을 처리할 수 없습니다                         |
| Dutch                  | Onverwerkbare Entiteit (422): Het verzoek kon niet verwerkt worden             |
| Portuguese (Brazilian) | Entidade Não Processável (422): A requisição não pôde ser processada           |
| Russian                | Необработанная сущность (422): Запрос не может быть обработан                  |
| Swedish                | Obearbetbar entitet (422): Begäran kunde inte bearbetas                        |
| Turkish                | İşlenemeyen Varlık (422): İstek işlenemedi                                     |
| Ukrainian              | Необроблювана сутність (422): Запит не може бути оброблений                    |
| Chinese (Simplified)   | 无法处理的实体(422)：无法处理请求                                              |

### `exception.network.unauthenticated`

| Locale                 | Translation                                             |
| ---------------------- | ------------------------------------------------------- |
| German                 | Nicht autorisiert (401): Authentifizierung erforderlich |
| English                | Unauthorized (401): Authentication required             |
| Spanish                | No autorizado (401): Se requiere autenticación          |
| French                 | Non autorisé (401) : Authentification requise           |
| Italian                | Non autorizzato (401): Autenticazione richiesta         |
| Japanese               | 未認証 (401): 認証が必要です                            |
| Korean                 | 인증되지 않음 (401): 인증이 필요합니다                  |
| Dutch                  | Ongeautoriseerd (401): Authenticatie vereist            |
| Portuguese (Brazilian) | Não Autorizado (401): Autenticação necessária           |
| Russian                | Неавторизован (401): Требуется аутентификация           |
| Swedish                | Obehörig (401): Autentisering krävs                     |
| Turkish                | Yetkisiz (401): Kimlik doğrulama gerekli                |
| Ukrainian              | Неавторизований (401): Потрібна автентифікація          |
| Chinese (Simplified)   | 未授权(401)：需要身份验证                               |

### `exception.network.undefined_endpoint`

| Locale                 | Translation                                                          |
| ---------------------- | -------------------------------------------------------------------- |
| German                 | Nicht gefunden (404): Der angeforderte Endpunkt existiert nicht      |
| English                | Not Found (404): The requested endpoint does not exist               |
| Spanish                | No encontrado (404): El endpoint solicitado no existe                |
| French                 | Non trouvé (404) : Le point de terminaison demandé n&#039;existe pas |
| Italian                | Non trovato (404): L&#039;endpoint richiesto non esiste              |
| Japanese               | 見つかりません (404): 要求されたエンドポイントは存在しません         |
| Korean                 | 찾을 수 없음 (404): 요청된 엔드포인트가 존재하지 않습니다            |
| Dutch                  | Niet Gevonden (404): Het gevraagde eindpunt bestaat niet             |
| Portuguese (Brazilian) | Não Encontrado (404): O endpoint solicitado não existe               |
| Russian                | Не найдено (404): Запрашиваемая конечная точка не существует         |
| Swedish                | Inte hittad (404): Den begärda slutpunkten existerar inte            |
| Turkish                | Bulunamadı (404): İstenen uç nokta mevcut değil                      |
| Ukrainian              | Не знайдено (404): Запитувана кінцева точка не існує                 |
| Chinese (Simplified)   | 未找到(404)：请求的端点不存在                                        |

### `exception.network.unexpected`

| Locale                 | Translation                         |
| ---------------------- | ----------------------------------- |
| German                 | Unerwartete Antwort vom Server      |
| English                | Unexpected response from the server |
| Spanish                | Respuesta inesperada del servidor   |
| French                 | Réponse inattendue du serveur       |
| Italian                | Risposta inaspettata dal server     |
| Japanese               | サーバーからの予期しないレスポンス  |
| Korean                 | 서버로부터 예상치 못한 응답         |
| Dutch                  | Onverwachte respons van de server   |
| Portuguese (Brazilian) | Resposta inesperada do servidor     |
| Russian                | Неожиданный ответ от сервера        |
| Swedish                | Oväntat svar från servern           |
| Turkish                | Sunucudan beklenmeyen yanıt         |
| Ukrainian              | Неочікувана відповідь від сервера   |
| Chinese (Simplified)   | 来自服务器的意外响应                |

### `network.listing_no_results`

| Locale                 | Translation                                                                                                              |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------ |
| German                 | Der Server hat %count% Seiten in Folge ohne Ergebnis zurückgegeben, daher kann die Auflistung nicht abgeschlossen werden |
| English                | The server returned %count% pages in a row without a result, so the listing cannot finish                                |
| Spanish                | El servidor devolvió %count% páginas seguidas sin ningún resultado, por lo que el listado no puede terminar              |
| French                 | Le serveur a renvoyé %count% pages de suite sans aucun résultat, la liste ne peut donc pas se terminer                   |
| Italian                | Il server ha restituito %count% pagine di fila senza alcun risultato, quindi l&#039;elenco non può essere completato     |
| Japanese               | サーバーが結果のないページを%count%ページ連続で返したため、一覧を完了できません                                          |
| Korean                 | 서버가 결과 없는 페이지를 %count%번 연속으로 반환했으므로 목록을 완료할 수 없습니다                                      |
| Dutch                  | De server gaf %count% pagina&#039;s achter elkaar zonder resultaat terug, waardoor de lijst niet kan worden voltooid     |
| Portuguese (Brazilian) | O servidor retornou %count% páginas seguidas sem nenhum resultado, portanto a listagem não pode ser concluída            |
| Russian                | Сервер вернул %count% страниц подряд без результата, поэтому список не может быть завершён                               |
| Swedish                | Servern returnerade %count% sidor i rad utan resultat, så listningen kan inte slutföras                                  |
| Turkish                | Sunucu art arda sonuç içermeyen %count% sayfa döndürdü, bu nedenle listeleme tamamlanamıyor                              |
| Ukrainian              | Сервер повернув %count% сторінок поспіль без результату, тому список не може бути завершено                              |
| Chinese (Simplified)   | 服务器连续返回了 %count% 页没有任何结果的页面，因此无法完成列表                                                          |

### `network.operation_response_too_large`

| Locale                 | Translation                                                                                                                                                                             |
| ---------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| German                 | Die Antwort ist größer als %limit% Bytes, das Limit für diese Operation, das httpMaxResponseBytes nicht erhöhen kann. Prüfen Sie, ob die URL des Clients auf Ihren OpenFGA-Server zeigt |
| English                | The response is larger than %limit% bytes, the limit for this operation, which httpMaxResponseBytes cannot raise. Check that the client&#039;s URL points to your OpenFGA server        |
| Spanish                | La respuesta supera los %limit% bytes, el límite de esta operación, que httpMaxResponseBytes no puede aumentar. Compruebe que la URL del cliente apunta a su servidor OpenFGA           |
| French                 | La réponse dépasse %limit% octets, la limite de cette opération, que httpMaxResponseBytes ne peut pas augmenter. Vérifiez que l&#039;URL du client pointe vers votre serveur OpenFGA    |
| Italian                | La risposta supera %limit% byte, il limite di questa operazione, che httpMaxResponseBytes non può aumentare. Verificare che l&#039;URL del client punti al server OpenFGA               |
| Japanese               | レスポンスがこの操作の上限の%limit%バイトを超えています。この上限はhttpMaxResponseBytesでは引き上げられません。クライアントのURLがOpenFGAサーバーを指していることを確認してください     |
| Korean                 | 응답이 이 작업의 제한인 %limit%바이트보다 큽니다. 이 제한은 httpMaxResponseBytes로 늘릴 수 없습니다. 클라이언트의 URL이 OpenFGA 서버를 가리키는지 확인하세요                            |
| Dutch                  | Het antwoord is groter dan %limit% bytes, de limiet voor deze bewerking, die httpMaxResponseBytes niet kan verhogen. Controleer of de URL van de client naar uw OpenFGA-server wijst    |
| Portuguese (Brazilian) | A resposta é maior que %limit% bytes, o limite desta operação, que httpMaxResponseBytes não pode aumentar. Verifique se a URL do cliente aponta para o seu servidor OpenFGA             |
| Russian                | Ответ превышает %limit% байт — лимит для этой операции, который нельзя увеличить с помощью httpMaxResponseBytes. Проверьте, что URL клиента указывает на ваш сервер OpenFGA             |
| Swedish                | Svaret är större än %limit% byte, gränsen för den här åtgärden, som httpMaxResponseBytes inte kan höja. Kontrollera att klientens URL pekar på din OpenFGA-server                       |
| Turkish                | Yanıt, bu işlemin sınırı olan %limit% bayttan büyük; bu sınır httpMaxResponseBytes ile artırılamaz. İstemcinin URL adresinin OpenFGA sunucunuzu gösterdiğini kontrol edin               |
| Ukrainian              | Відповідь перевищує %limit% байтів — ліміт для цієї операції, який не можна збільшити за допомогою httpMaxResponseBytes. Перевірте, що URL клієнта вказує на ваш сервер OpenFGA         |
| Chinese (Simplified)   | 响应大于此操作的 %limit% 字节限制，该限制无法通过 httpMaxResponseBytes 提高。请检查客户端的 URL 是否指向您的 OpenFGA 服务器                                                             |

### `network.response_too_large`

| Locale                 | Translation                                            |
| ---------------------- | ------------------------------------------------------ |
| German                 | Die Antwort ist größer als das Limit von %limit% Bytes |
| English                | The response is larger than the limit of %limit% bytes |
| Spanish                | La respuesta supera el límite de %limit% bytes         |
| French                 | La réponse dépasse la limite de %limit% octets         |
| Italian                | La risposta supera il limite di %limit% byte           |
| Japanese               | レスポンスが上限の%limit%バイトを超えています          |
| Korean                 | 응답이 %limit%바이트 제한보다 큽니다                   |
| Dutch                  | Het antwoord is groter dan de limiet van %limit% bytes |
| Portuguese (Brazilian) | A resposta é maior que o limite de %limit% bytes       |
| Russian                | Ответ превышает лимит в %limit% байт                   |
| Swedish                | Svaret är större än gränsen på %limit% byte            |
| Turkish                | Yanıt %limit% baytlık sınırdan büyük                   |
| Ukrainian              | Відповідь перевищує ліміт у %limit% байтів             |
| Chinese (Simplified)   | 响应大于 %limit% 字节的限制                            |

### `network.stream_line_too_large`

| Locale                 | Translation                                                                     |
| ---------------------- | ------------------------------------------------------------------------------- |
| German                 | Eine Zeile der gestreamten Antwort ist länger als das Limit von %limit% Bytes   |
| English                | A line of the streamed response is longer than the limit of %limit% bytes       |
| Spanish                | Una línea de la respuesta transmitida supera el límite de %limit% bytes         |
| French                 | Une ligne de la réponse en flux dépasse la limite de %limit% octets             |
| Italian                | Una riga della risposta in streaming supera il limite di %limit% byte           |
| Japanese               | ストリーミングレスポンスの行が上限の%limit%バイトを超えています                 |
| Korean                 | 스트리밍 응답의 한 줄이 %limit%바이트 제한보다 깁니다                           |
| Dutch                  | Een regel van het gestreamde antwoord is langer dan de limiet van %limit% bytes |
| Portuguese (Brazilian) | Uma linha da resposta transmitida excede o limite de %limit% bytes              |
| Russian                | Строка потокового ответа превышает лимит в %limit% байт                         |
| Swedish                | En rad i det strömmade svaret är längre än gränsen på %limit% byte              |
| Turkish                | Akış yanıtındaki bir satır %limit% baytlık sınırdan uzun                        |
| Ukrainian              | Рядок потокової відповіді перевищує ліміт у %limit% байтів                      |
| Chinese (Simplified)   | 流式响应中的一行超过了 %limit% 字节的限制                                       |

### `network.stream_no_results`

| Locale                 | Translation                                                      |
| ---------------------- | ---------------------------------------------------------------- |
| German                 | Der Stream hat %count% Zeilen in Folge ohne Ergebnis gesendet    |
| English                | The stream sent %count% lines in a row without a result          |
| Spanish                | El flujo envió %count% líneas seguidas sin ningún resultado      |
| French                 | Le flux a envoyé %count% lignes de suite sans aucun résultat     |
| Italian                | Lo stream ha inviato %count% righe di fila senza alcun risultato |
| Japanese               | ストリームが結果なしの行を%count%行連続で送信しました            |
| Korean                 | 스트림이 결과 없이 %count%줄을 연속으로 보냈습니다               |
| Dutch                  | De stream stuurde %count% regels achter elkaar zonder resultaat  |
| Portuguese (Brazilian) | O fluxo enviou %count% linhas seguidas sem nenhum resultado      |
| Russian                | Поток отправил %count% строк подряд без результата               |
| Swedish                | Strömmen skickade %count% rader i rad utan resultat              |
| Turkish                | Akış sonuç içermeyen %count% satırı art arda gönderdi            |
| Ukrainian              | Потік надіслав %count% рядків поспіль без результату             |
| Chinese (Simplified)   | 流连续发送了 %count% 行，其中没有任何结果                        |

### `network.stream_stalled`

| Locale                 | Translation                                               |
| ---------------------- | --------------------------------------------------------- |
| German                 | Die gestreamte Antwort wurde vor ihrem Ende unterbrochen  |
| English                | The streamed response stopped before it ended             |
| Spanish                | La respuesta transmitida se detuvo antes de terminar      |
| French                 | La réponse en flux s&#039;est arrêtée avant sa fin        |
| Italian                | La risposta in streaming si è interrotta prima della fine |
| Japanese               | ストリーミングレスポンスが終了前に停止しました            |
| Korean                 | 스트리밍 응답이 끝나기 전에 멈췄습니다                    |
| Dutch                  | Het gestreamde antwoord stopte voordat het was afgelopen  |
| Portuguese (Brazilian) | A resposta transmitida parou antes de terminar            |
| Russian                | Потоковый ответ прервался, не дойдя до конца              |
| Swedish                | Det strömmade svaret stannade innan det var slut          |
| Turkish                | Akış yanıtı bitmeden durdu                                |
| Ukrainian              | Потокова відповідь зупинилася, не дійшовши до кінця       |
| Chinese (Simplified)   | 流式响应在结束前停止了                                    |

### `network.unexpected_status`

| Locale                 | Translation                                                              |
| ---------------------- | ------------------------------------------------------------------------ |
| German                 | API antwortete mit einem unerwarteten Statuscode: %status_code%          |
| English                | API responded with an unexpected status code: %status_code%              |
| Spanish                | La API respondió con un código de estado inesperado: %status_code%       |
| French                 | L&#039;API a répondu avec un code de statut inattendu : %status_code%    |
| Italian                | L&#039;API ha risposto con un codice di stato inaspettato: %status_code% |
| Japanese               | APIが予期しないステータスコードで応答しました: %status_code%             |
| Korean                 | API가 예상치 못한 상태 코드로 응답했습니다: %status_code%                |
| Dutch                  | API reageerde met een onverwachte statuscode: %status_code%              |
| Portuguese (Brazilian) | API respondeu com código de status inesperado: %status_code%             |
| Russian                | API ответил неожиданным кодом состояния: %status_code%                   |
| Swedish                | API svarade med en oväntad statuskod: %status_code%                      |
| Turkish                | API beklenmeyen durum koduyla yanıt verdi: %status_code%                 |
| Ukrainian              | API відповів неочікуваним кодом стану: %status_code%                     |
| Chinese (Simplified)   | API返回了意外的状态代码：%status_code%                                   |

### `client.no_last_request_found`

| Locale                 | Translation                          |
| ---------------------- | ------------------------------------ |
| German                 | Keine letzte Anfrage gefunden        |
| English                | No last request found                |
| Spanish                | No se encontró la última solicitud   |
| French                 | Aucune dernière requête trouvée      |
| Italian                | Nessuna ultima richiesta trovata     |
| Japanese               | 最後のリクエストが見つかりません     |
| Korean                 | 마지막 요청을 찾을 수 없습니다       |
| Dutch                  | Geen laatste verzoek gevonden        |
| Portuguese (Brazilian) | Nenhuma última requisição encontrada |
| Russian                | Последний запрос не найден           |
| Swedish                | Ingen senaste förfrågan hittades     |
| Turkish                | Son istek bulunamadı                 |
| Ukrainian              | Останній запит не знайдено           |
| Chinese (Simplified)   | 未找到最后的请求                     |

### `request.authzen_page_limit_invalid`

| Locale                 | Translation                                                                     |
| ---------------------- | ------------------------------------------------------------------------------- |
| German                 | Das AuthZEN-Seitenlimit muss zwischen 1 und 1000 liegen, erhalten: %limit%      |
| English                | The AuthZEN page limit must be between 1 and 1000, got %limit%                  |
| Spanish                | El límite de página de AuthZEN debe estar entre 1 y 1000, se recibió %limit%    |
| French                 | La limite de page AuthZEN doit être comprise entre 1 et 1000, reçu %limit%      |
| Italian                | Il limite di pagina AuthZEN deve essere compreso tra 1 e 1000, ricevuto %limit% |
| Japanese               | AuthZENのページ上限は1から1000の間である必要があります（指定値: %limit%）       |
| Korean                 | AuthZEN 페이지 제한은 1에서 1000 사이여야 합니다. 받은 값: %limit%              |
| Dutch                  | De AuthZEN-paginalimiet moet tussen 1 en 1000 liggen, ontvangen: %limit%        |
| Portuguese (Brazilian) | O limite de página do AuthZEN deve estar entre 1 e 1000, recebido %limit%       |
| Russian                | Лимит страницы AuthZEN должен быть от 1 до 1000, получено %limit%               |
| Swedish                | AuthZEN-sidgränsen måste vara mellan 1 och 1000, fick %limit%                   |
| Turkish                | AuthZEN sayfa sınırı 1 ile 1000 arasında olmalıdır, alınan: %limit%             |
| Ukrainian              | Ліміт сторінки AuthZEN має бути від 1 до 1000, отримано %limit%                 |
| Chinese (Simplified)   | AuthZEN 页面限制必须介于 1 和 1000 之间，实际为 %limit%                         |

### `request.continuation_token_empty`

| Locale                 | Translation                                    |
| ---------------------- | ---------------------------------------------- |
| German                 | Fortsetzungstoken darf nicht leer sein         |
| English                | Continuation token cannot be empty             |
| Spanish                | El token de continuación no puede estar vacío  |
| French                 | Le jeton de continuation ne peut pas être vide |
| Italian                | Il token di continuazione non può essere vuoto |
| Japanese               | 継続トークンを空にすることはできません         |
| Korean                 | 연속 토큰은 비어있을 수 없습니다               |
| Dutch                  | Vervolgtoken kan niet leeg zijn                |
| Portuguese (Brazilian) | Token de continuação não pode estar vazio      |
| Russian                | Токен продолжения не может быть пустым         |
| Swedish                | Fortsättningstoken kan inte vara tomt          |
| Turkish                | Devam tokeni boş olamaz                        |
| Ukrainian              | Токен продовження не може бути порожнім        |
| Chinese (Simplified)   | 继续令牌不能为空                               |

### `request.invalid_encoding`

| Locale                 | Translation                                                                                                             |
| ---------------------- | ----------------------------------------------------------------------------------------------------------------------- |
| German                 | Ein Wert in der Anfrage ist kein gültiges UTF-8. Konvertieren Sie ihn in UTF-8, bevor Sie ihn an das SDK übergeben      |
| English                | A value in the request is not valid UTF-8. Convert it to UTF-8 before you pass it to the SDK                            |
| Spanish                | Un valor de la solicitud no es UTF-8 válido. Conviértalo a UTF-8 antes de pasarlo al SDK                                |
| French                 | Une valeur de la requête n&#039;est pas de l&#039;UTF-8 valide. Convertissez-la en UTF-8 avant de la transmettre au SDK |
| Italian                | Un valore nella richiesta non è UTF-8 valido. Convertirlo in UTF-8 prima di passarlo all&#039;SDK                       |
| Japanese               | リクエスト内の値が有効なUTF-8ではありません。SDKに渡す前にUTF-8に変換してください                                       |
| Korean                 | 요청의 값이 유효한 UTF-8이 아닙니다. SDK에 전달하기 전에 UTF-8로 변환하세요                                             |
| Dutch                  | Een waarde in het verzoek is geen geldige UTF-8. Converteer deze naar UTF-8 voordat u deze aan de SDK doorgeeft         |
| Portuguese (Brazilian) | Um valor na requisição não é UTF-8 válido. Converta-o para UTF-8 antes de passá-lo ao SDK                               |
| Russian                | Значение в запросе не является допустимой строкой UTF-8. Преобразуйте его в UTF-8 перед передачей в SDK                 |
| Swedish                | Ett värde i förfrågan är inte giltig UTF-8. Konvertera det till UTF-8 innan du skickar det till SDK:n                   |
| Turkish                | İstekteki bir değer geçerli UTF-8 değil. SDK&#039;ya iletmeden önce UTF-8&#039;e dönüştürün                             |
| Ukrainian              | Значення в запиті не є коректним UTF-8. Перетворіть його на UTF-8 перед передачею до SDK                                |
| Chinese (Simplified)   | 请求中的某个值不是有效的 UTF-8。请先将其转换为 UTF-8，再传给 SDK                                                        |

### `request.model_id_empty`

| Locale                 | Translation                                                   |
| ---------------------- | ------------------------------------------------------------- |
| German                 | Autorisierungsmodell-ID darf nicht leer sein                  |
| English                | Authorization Model ID cannot be empty                        |
| Spanish                | El ID del modelo de autorización no puede estar vacío         |
| French                 | L&#039;ID du modèle d&#039;autorisation ne peut pas être vide |
| Italian                | L&#039;ID del modello di autorizzazione non può essere vuoto  |
| Japanese               | 認可モデルIDを空にすることはできません                        |
| Korean                 | 인증 모델 ID는 비어있을 수 없습니다                           |
| Dutch                  | Autorisatiemodel-ID kan niet leeg zijn                        |
| Portuguese (Brazilian) | ID do modelo de autorização não pode estar vazio              |
| Russian                | ID модели авторизации не может быть пустым                    |
| Swedish                | Auktorisationsmodell-ID kan inte vara tomt                    |
| Turkish                | Yetkilendirme Modeli ID boş olamaz                            |
| Ukrainian              | ID моделі авторизації не може бути порожнім                   |
| Chinese (Simplified)   | 授权模型ID不能为空                                            |

### `request.model_id_invalid`

| Locale                 | Translation                                                                   |
| ---------------------- | ----------------------------------------------------------------------------- |
| German                 | Autorisierungsmodell-ID darf nicht &quot;.&quot; oder &quot;..&quot; sein     |
| English                | Authorization Model ID cannot be &quot;.&quot; or &quot;..&quot;              |
| Spanish                | El ID del modelo de autorización no puede ser &quot;.&quot; ni &quot;..&quot; |
| French                 | L&#039;ID du modèle d&#039;autorisation ne peut pas être « . » ou « .. »      |
| Italian                | L&#039;ID del modello di autorizzazione non può essere «.» o «..»             |
| Japanese               | 認可モデルIDを&quot;.&quot;または&quot;..&quot;にすることはできません         |
| Korean                 | 인증 모델 ID는 &quot;.&quot; 또는 &quot;..&quot;일 수 없습니다                |
| Dutch                  | Autorisatiemodel-ID kan niet &quot;.&quot; of &quot;..&quot; zijn             |
| Portuguese (Brazilian) | ID do modelo de autorização não pode ser &quot;.&quot; ou &quot;..&quot;      |
| Russian                | ID модели авторизации не может быть &quot;.&quot; или &quot;..&quot;          |
| Swedish                | Auktorisationsmodell-ID kan inte vara &quot;.&quot; eller &quot;..&quot;      |
| Turkish                | Yetkilendirme Modeli ID &quot;.&quot; veya &quot;..&quot; olamaz              |
| Ukrainian              | ID моделі авторизації не може бути &quot;.&quot; або &quot;..&quot;           |
| Chinese (Simplified)   | 授权模型ID不能为&quot;.&quot;或&quot;..&quot;                                 |

### `request.object_empty`

| Locale                 | Translation                            |
| ---------------------- | -------------------------------------- |
| German                 | Objekt darf nicht leer sein            |
| English                | Object cannot be empty                 |
| Spanish                | El objeto no puede estar vacío         |
| French                 | L&#039;objet ne peut pas être vide     |
| Italian                | L&#039;oggetto non può essere vuoto    |
| Japanese               | オブジェクトを空にすることはできません |
| Korean                 | 객체는 비어있을 수 없습니다            |
| Dutch                  | Object kan niet leeg zijn              |
| Portuguese (Brazilian) | Objeto não pode estar vazio            |
| Russian                | Объект не может быть пустым            |
| Swedish                | Objekt kan inte vara tomt              |
| Turkish                | Nesne boş olamaz                       |
| Ukrainian              | Об&#039;єкт не може бути порожнім      |
| Chinese (Simplified)   | 对象不能为空                           |

### `request.object_type_empty`

| Locale                 | Translation                                  |
| ---------------------- | -------------------------------------------- |
| German                 | Objekttyp darf nicht leer sein               |
| English                | Object type cannot be empty                  |
| Spanish                | El tipo de objeto no puede estar vacío       |
| French                 | Le type d&#039;objet ne peut pas être vide   |
| Italian                | Il tipo di oggetto non può essere vuoto      |
| Japanese               | オブジェクトタイプを空にすることはできません |
| Korean                 | 객체 타입은 비어있을 수 없습니다             |
| Dutch                  | Objecttype kan niet leeg zijn                |
| Portuguese (Brazilian) | Tipo de objeto não pode estar vazio          |
| Russian                | Тип объекта не может быть пустым             |
| Swedish                | Objekttyp kan inte vara tom                  |
| Turkish                | Nesne türü boş olamaz                        |
| Ukrainian              | Тип об&#039;єкта не може бути порожнім       |
| Chinese (Simplified)   | 对象类型不能为空                             |

### `request.page_size_invalid`

| Locale                 | Translation                                        |
| ---------------------- | -------------------------------------------------- |
| German                 | Ungültige pageSize für %className% bereitgestellt  |
| English                | Invalid pageSize provided to %className%           |
| Spanish                | pageSize inválido proporcionado a %className%      |
| French                 | pageSize invalide fourni à %className%             |
| Italian                | pageSize non valido fornito a %className%          |
| Japanese               | %className%に無効なpageSizeが提供されました        |
| Korean                 | %className%에 잘못된 pageSize가 제공되었습니다     |
| Dutch                  | Ongeldige pageSize verstrekt aan %className%       |
| Portuguese (Brazilian) | pageSize inválido fornecido para %className%       |
| Russian                | Недопустимый pageSize предоставлен для %className% |
| Swedish                | Ogiltig pageSize tillhandahållen till %className%  |
| Turkish                | %className% için geçersiz pageSize sağlandı        |
| Ukrainian              | Недійсний pageSize надано для %className%          |
| Chinese (Simplified)   | 提供给%className%的pageSize无效                    |

### `request.relation_empty`

| Locale                 | Translation                       |
| ---------------------- | --------------------------------- |
| German                 | Relation darf nicht leer sein     |
| English                | Relation cannot be empty          |
| Spanish                | La relación no puede estar vacía  |
| French                 | La relation ne peut pas être vide |
| Italian                | La relazione non può essere vuota |
| Japanese               | 関係を空にすることはできません    |
| Korean                 | 관계는 비어있을 수 없습니다       |
| Dutch                  | Relatie kan niet leeg zijn        |
| Portuguese (Brazilian) | Relação não pode estar vazia      |
| Russian                | Отношение не может быть пустым    |
| Swedish                | Relation kan inte vara tom        |
| Turkish                | İlişki boş olamaz                 |
| Ukrainian              | Відношення не може бути порожнім  |
| Chinese (Simplified)   | 关系不能为空                      |

### `request.store_id_empty`

| Locale                 | Translation                                |
| ---------------------- | ------------------------------------------ |
| German                 | Store-ID darf nicht leer sein              |
| English                | Store ID cannot be empty                   |
| Spanish                | El ID del almacén no puede estar vacío     |
| French                 | L&#039;ID du magasin ne peut pas être vide |
| Italian                | L&#039;ID dello store non può essere vuoto |
| Japanese               | ストアIDを空にすることはできません         |
| Korean                 | 스토어 ID는 비어있을 수 없습니다           |
| Dutch                  | Store-ID kan niet leeg zijn                |
| Portuguese (Brazilian) | ID do store não pode estar vazio           |
| Russian                | ID хранилища не может быть пустым          |
| Swedish                | Butiks-ID kan inte vara tomt               |
| Turkish                | Mağaza ID boş olamaz                       |
| Ukrainian              | ID сховища не може бути порожнім           |
| Chinese (Simplified)   | 存储ID不能为空                             |

### `request.store_id_invalid`

| Locale                 | Translation                                                       |
| ---------------------- | ----------------------------------------------------------------- |
| German                 | Store-ID darf nicht &quot;.&quot; oder &quot;..&quot; sein        |
| English                | Store ID cannot be &quot;.&quot; or &quot;..&quot;                |
| Spanish                | El ID del almacén no puede ser &quot;.&quot; ni &quot;..&quot;    |
| French                 | L&#039;ID du magasin ne peut pas être « . » ou « .. »             |
| Italian                | L&#039;ID dello store non può essere «.» o «..»                   |
| Japanese               | ストアIDを&quot;.&quot;または&quot;..&quot;にすることはできません |
| Korean                 | 스토어 ID는 &quot;.&quot; 또는 &quot;..&quot;일 수 없습니다       |
| Dutch                  | Store-ID kan niet &quot;.&quot; of &quot;..&quot; zijn            |
| Portuguese (Brazilian) | ID do store não pode ser &quot;.&quot; ou &quot;..&quot;          |
| Russian                | ID хранилища не может быть &quot;.&quot; или &quot;..&quot;       |
| Swedish                | Butiks-ID kan inte vara &quot;.&quot; eller &quot;..&quot;        |
| Turkish                | Mağaza ID &quot;.&quot; veya &quot;..&quot; olamaz                |
| Ukrainian              | ID сховища не може бути &quot;.&quot; або &quot;..&quot;          |
| Chinese (Simplified)   | 存储ID不能为&quot;.&quot;或&quot;..&quot;                         |

### `request.store_name_empty`

| Locale                 | Translation                                |
| ---------------------- | ------------------------------------------ |
| German                 | Store-Name darf nicht leer sein            |
| English                | Store name cannot be empty                 |
| Spanish                | El nombre del almacén no puede estar vacío |
| French                 | Le nom du magasin ne peut pas être vide    |
| Italian                | Il nome dello store non può essere vuoto   |
| Japanese               | ストア名を空にすることはできません         |
| Korean                 | 스토어 이름은 비어있을 수 없습니다         |
| Dutch                  | Storenaam kan niet leeg zijn               |
| Portuguese (Brazilian) | Nome do store não pode estar vazio         |
| Russian                | Имя хранилища не может быть пустым         |
| Swedish                | Butiksnamn kan inte vara tomt              |
| Turkish                | Mağaza adı boş olamaz                      |
| Ukrainian              | Ім&#039;я сховища не може бути порожнім    |
| Chinese (Simplified)   | 存储名称不能为空                           |

### `request.transactional_limit_exceeded`

| Locale                 | Translation                                                                                                                                                             |
| ---------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| German                 | Transaktionale writeTuples-Grenze überschritten: %count% Operationen (max. 100). Verwenden Sie den nicht-transaktionalen Modus oder teilen Sie in mehrere Anfragen auf. |
| English                | Transactional writeTuples exceeded limit: %count% operations (max 100). Use non-transactional mode or split into multiple requests.                                     |
| Spanish                | WriteTuples transaccional excedió el límite: %count% operaciones (máx. 100). Use modo no transaccional o divida en múltiples solicitudes.                               |
| French                 | Limite de writeTuples transactionnel dépassée : %count% opérations (max 100). Utilisez le mode non transactionnel ou divisez en plusieurs requêtes.                     |
| Italian                | writeTuples transazionale ha superato il limite: %count% operazioni (massimo 100). Usa la modalità non transazionale o dividi in più richieste.                         |
| Japanese               | トランザクショナルwriteTuplesが制限を超えました: %count%個の操作（最大100個）。非トランザクショナルモードを使用するか、複数のリクエストに分割してください。             |
| Korean                 | 트랜잭션 writeTuples가 제한을 초과했습니다: %count%개 작업 (최대 100개). 비트랜잭션 모드를 사용하거나 여러 요청으로 분할하세요.                                         |
| Dutch                  | Transactionele writeTuples heeft limiet overschreden: %count% operaties (max 100). Gebruik niet-transactionele modus of verdeel over meerdere verzoeken.                |
| Portuguese (Brazilian) | WriteTuples transacional excedeu limite: %count% operações (máx 100). Use modo não-transacional ou divida em múltiplas requisições.                                     |
| Russian                | Транзакционный writeTuples превысил лимит: %count% операций (максимум 100). Используйте нетранзакционный режим или разделите на несколько запросов.                     |
| Swedish                | Transaktionell writeTuples överskred gränsen: %count% operationer (max 100). Använd icke-transaktionellt läge eller dela upp i flera förfrågningar.                     |
| Turkish                | İşlemsel writeTuples sınırı aştı: %count% işlem (maksimum 100). İşlemsel olmayan modu kullanın veya birden fazla isteğe bölün.                                          |
| Ukrainian              | Транзакційний writeTuples перевищив ліміт: %count% операцій (максимум 100). Використовуйте нетранзакційний режим або розділіть на кілька запитів.                       |
| Chinese (Simplified)   | 事务性writeTuples超出限制：%count%个操作（最大100个）。请使用非事务模式或拆分为多个请求。                                                                               |

### `request.type_empty`

| Locale                 | Translation                      |
| ---------------------- | -------------------------------- |
| German                 | Typ darf nicht leer sein         |
| English                | Type cannot be empty             |
| Spanish                | El tipo no puede estar vacío     |
| French                 | Le type ne peut pas être vide    |
| Italian                | Il tipo non può essere vuoto     |
| Japanese               | タイプを空にすることはできません |
| Korean                 | 타입은 비어있을 수 없습니다      |
| Dutch                  | Type kan niet leeg zijn          |
| Portuguese (Brazilian) | Tipo não pode estar vazio        |
| Russian                | Тип не может быть пустым         |
| Swedish                | Typ kan inte vara tom            |
| Turkish                | Tür boş olamaz                   |
| Ukrainian              | Тип не може бути порожнім        |
| Chinese (Simplified)   | 类型不能为空                     |

### `request.user_empty`

| Locale                 | Translation                              |
| ---------------------- | ---------------------------------------- |
| German                 | Benutzer darf nicht leer sein            |
| English                | User cannot be empty                     |
| Spanish                | El usuario no puede estar vacío          |
| French                 | L&#039;utilisateur ne peut pas être vide |
| Italian                | L&#039;utente non può essere vuoto       |
| Japanese               | ユーザーを空にすることはできません       |
| Korean                 | 사용자는 비어있을 수 없습니다            |
| Dutch                  | Gebruiker kan niet leeg zijn             |
| Portuguese (Brazilian) | Usuário não pode estar vazio             |
| Russian                | Пользователь не может быть пустым        |
| Swedish                | Användare kan inte vara tom              |
| Turkish                | Kullanıcı boş olamaz                     |
| Ukrainian              | Користувач не може бути порожнім         |
| Chinese (Simplified)   | 用户不能为空                             |

### `response.unexpected_type`

| Locale                 | Translation                              |
| ---------------------- | ---------------------------------------- |
| German                 | Unerwarteter Antworttyp erhalten         |
| English                | Unexpected response type received        |
| Spanish                | Tipo de respuesta inesperado recibido    |
| French                 | Type de réponse inattendu reçu           |
| Italian                | Tipo di risposta inaspettato ricevuto    |
| Japanese               | 予期しないレスポンスタイプを受信しました |
| Korean                 | 예상치 못한 응답 타입을 받았습니다       |
| Dutch                  | Onverwacht responstype ontvangen         |
| Portuguese (Brazilian) | Tipo de resposta inesperado recebido     |
| Russian                | Получен неожиданный тип ответа           |
| Swedish                | Oväntad svarstyp mottagen                |
| Turkish                | Beklenmeyen yanıt türü alındı            |
| Ukrainian              | Отримано неочікуваний тип відповіді      |
| Chinese (Simplified)   | 收到意外的响应类型                       |

### `result.failure_no_value`

| Locale                 | Translation                         |
| ---------------------- | ----------------------------------- |
| German                 | Fehlschlag hat keinen Wert          |
| English                | Failure has no value                |
| Spanish                | El resultado fallido no tiene valor |
| French                 | L&#039;échec n&#039;a pas de valeur |
| Italian                | Il fallimento non ha valore         |
| Japanese               | 失敗には値がありません              |
| Korean                 | 실패에는 값이 없습니다              |
| Dutch                  | Falen heeft geen waarde             |
| Portuguese (Brazilian) | Falha não tem valor                 |
| Russian                | Неудача не имеет значения           |
| Swedish                | Misslyckande har inget värde        |
| Turkish                | Başarısızlığın değeri yok           |
| Ukrainian              | Невдача не має значення             |
| Chinese (Simplified)   | 失败没有值                          |

### `result.success_no_error`

| Locale                 | Translation                          |
| ---------------------- | ------------------------------------ |
| German                 | Erfolg hat keinen Fehler             |
| English                | Success has no error                 |
| Spanish                | El resultado exitoso no tiene error  |
| French                 | Le succès n&#039;a pas d&#039;erreur |
| Italian                | Il successo non ha errori            |
| Japanese               | 成功にはエラーがありません           |
| Korean                 | 성공에는 오류가 없습니다             |
| Dutch                  | Succes heeft geen fout               |
| Portuguese (Brazilian) | Sucesso não tem erro                 |
| Russian                | Успех не имеет ошибки                |
| Swedish                | Framgång har inget fel               |
| Turkish                | Başarının hatası yok                 |
| Ukrainian              | Успіх не має помилки                 |
| Chinese (Simplified)   | 成功没有错误                         |

### `schema.class_not_found`

| Locale                 | Translation                                                                                     |
| ---------------------- | ----------------------------------------------------------------------------------------------- |
| German                 | Klasse &#039;%className%&#039; existiert nicht oder kann nicht automatisch geladen werden       |
| English                | Class &quot;%className%&quot; does not exist or cannot be autoloaded                            |
| Spanish                | La clase &quot;%className%&quot; no existe o no se puede cargar automáticamente                 |
| French                 | La classe &quot;%className%&quot; n&#039;existe pas ou ne peut pas être chargée automatiquement |
| Italian                | La classe &quot;%className%&quot; non esiste o non può essere auto-caricata                     |
| Japanese               | クラス「%className%」は存在しないか、自動読み込みできません                                     |
| Korean                 | 클래스 &quot;%className%&quot;가 존재하지 않거나 자동로드할 수 없습니다                         |
| Dutch                  | Klasse &quot;%className%&quot; bestaat niet of kan niet automatisch geladen worden              |
| Portuguese (Brazilian) | Classe &quot;%className%&quot; não existe ou não pode ser carregada automaticamente             |
| Russian                | Класс &quot;%className%&quot; не существует или не может быть автозагружен                      |
| Swedish                | Klass &quot;%className%&quot; existerar inte eller kan inte autoladdas                          |
| Turkish                | Sınıf &quot;%className%&quot; mevcut değil veya otomatik yüklenemiyor                           |
| Ukrainian              | Клас &quot;%className%&quot; не існує або не може бути автозавантажений                         |
| Chinese (Simplified)   | 类&quot;%className%&quot;不存在或无法自动加载                                                   |

### `schema.item_type_not_found`

| Locale                 | Translation                                                                                                |
| ---------------------- | ---------------------------------------------------------------------------------------------------------- |
| German                 | Elementtyp &#039;%itemType%&#039; existiert nicht oder kann nicht automatisch geladen werden               |
| English                | Item type &quot;%itemType%&quot; does not exist or cannot be autoloaded                                    |
| Spanish                | El tipo de elemento &quot;%itemType%&quot; no existe o no se puede cargar automáticamente                  |
| French                 | Le type d&#039;élément &quot;%itemType%&quot; n&#039;existe pas ou ne peut pas être chargé automatiquement |
| Italian                | Il tipo di elemento &quot;%itemType%&quot; non esiste o non può essere auto-caricato                       |
| Japanese               | アイテムタイプ「%itemType%」は存在しないか、自動読み込みできません                                         |
| Korean                 | 항목 타입 &quot;%itemType%&quot;이 존재하지 않거나 자동로드할 수 없습니다                                  |
| Dutch                  | Itemtype &quot;%itemType%&quot; bestaat niet of kan niet automatisch geladen worden                        |
| Portuguese (Brazilian) | Tipo de item &quot;%itemType%&quot; não existe ou não pode ser carregado automaticamente                   |
| Russian                | Тип элемента &quot;%itemType%&quot; не существует или не может быть автозагружен                           |
| Swedish                | Objekttyp &quot;%itemType%&quot; existerar inte eller kan inte autoladdas                                  |
| Turkish                | Öğe türü &quot;%itemType%&quot; mevcut değil veya otomatik yüklenemiyor                                    |
| Ukrainian              | Тип елемента &quot;%itemType%&quot; не існує або не може бути автозавантажений                             |
| Chinese (Simplified)   | 项目类型&quot;%itemType%&quot;不存在或无法自动加载                                                         |

### `schema.value_not_accepted`

| Locale                 | Translation                                                           |
| ---------------------- | --------------------------------------------------------------------- |
| German                 | Die Daten enthalten einen Wert, den %className% nicht akzeptiert      |
| English                | The data holds a value that %className% does not accept               |
| Spanish                | Los datos contienen un valor que %className% no acepta                |
| French                 | Les données contiennent une valeur que %className% n&#039;accepte pas |
| Italian                | I dati contengono un valore che %className% non accetta               |
| Japanese               | データに%className%が受け付けない値が含まれています                   |
| Korean                 | 데이터에 %className%에서 허용하지 않는 값이 있습니다                  |
| Dutch                  | De gegevens bevatten een waarde die %className% niet accepteert       |
| Portuguese (Brazilian) | Os dados contêm um valor que %className% não aceita                   |
| Russian                | Данные содержат значение, которое %className% не принимает            |
| Swedish                | Datan innehåller ett värde som %className% inte accepterar            |
| Turkish                | Veriler, %className% tarafından kabul edilmeyen bir değer içeriyor    |
| Ukrainian              | Дані містять значення, яке %className% не приймає                     |
| Chinese (Simplified)   | 数据包含 %className% 不接受的值                                       |

### `exception.serialization.could_not_add_items_to_collection`

| Locale                 | Translation                                                        |
| ---------------------- | ------------------------------------------------------------------ |
| German                 | Elemente konnten nicht zu Sammlung %className% hinzugefügt werden  |
| English                | Could not add items to collection %className%                      |
| Spanish                | No se pudieron agregar elementos a la colección %className%        |
| French                 | Impossible d&#039;ajouter des éléments à la collection %className% |
| Italian                | Impossibile aggiungere elementi alla collezione %className%        |
| Japanese               | コレクション%className%にアイテムを追加できませんでした            |
| Korean                 | 컬렉션 %className%에 항목을 추가할 수 없습니다                     |
| Dutch                  | Kon geen items toevoegen aan verzameling %className%               |
| Portuguese (Brazilian) | Não foi possível adicionar itens à coleção %className%             |
| Russian                | Не удалось добавить элементы в коллекцию %className%               |
| Swedish                | Kunde inte lägga till objekt i samling %className%                 |
| Turkish                | %className% koleksiyonuna öğeler eklenemedi                        |
| Ukrainian              | Не вдалося додати елементи до колекції %className%                 |
| Chinese (Simplified)   | 无法向集合%className%添加项目                                      |

### `exception.serialization.empty_collection`

| Locale                 | Translation                            |
| ---------------------- | -------------------------------------- |
| German                 | Sammlung darf nicht leer sein          |
| English                | Collection cannot be empty             |
| Spanish                | La colección no puede estar vacía      |
| French                 | La collection ne peut pas être vide    |
| Italian                | La collezione non può essere vuota     |
| Japanese               | コレクションを空にすることはできません |
| Korean                 | 컬렉션은 비어있을 수 없습니다          |
| Dutch                  | Verzameling kan niet leeg zijn         |
| Portuguese (Brazilian) | Coleção não pode estar vazia           |
| Russian                | Коллекция не может быть пустой         |
| Swedish                | Samling kan inte vara tom              |
| Turkish                | Koleksiyon boş olamaz                  |
| Ukrainian              | Колекція не може бути порожньою        |
| Chinese (Simplified)   | 集合不能为空                           |

### `exception.serialization.invalid_item_type`

| Locale                 | Translation                                                                                                |
| ---------------------- | ---------------------------------------------------------------------------------------------------------- |
| German                 | Ungültiger Elementtyp für %property% in %className%: erwartet %expected%, erhalten %actual_type%           |
| English                | Invalid item type for %property% in %className%: expected %expected%, got %actual_type%                    |
| Spanish                | Tipo de elemento inválido para %property% en %className%: se esperaba %expected%, se obtuvo %actual_type%  |
| French                 | Type d&#039;élément invalide pour %property% dans %className% : %expected% attendu, %actual_type% obtenu   |
| Italian                | Tipo di elemento non valido per %property% in %className%: atteso %expected%, ottenuto %actual_type%       |
| Japanese               | %className%の%property%に無効なアイテムタイプです: %expected%が期待されますが%actual_type%が取得されました |
| Korean                 | %className%의 %property%에 대한 잘못된 항목 타입: %expected%이 예상되지만 %actual_type%을 받았습니다       |
| Dutch                  | Ongeldig itemtype voor %property% in %className%: verwacht %expected%, kreeg %actual_type%                 |
| Portuguese (Brazilian) | Tipo de item inválido para %property% em %className%: esperado %expected%, obtido %actual_type%            |
| Russian                | Недопустимый тип элемента для %property% в %className%: ожидается %expected%, получено %actual_type%       |
| Swedish                | Ogiltig objekttyp för %property% i %className%: förväntad %expected%, fick %actual_type%                   |
| Turkish                | %className% içindeki %property% için geçersiz öğe türü: %expected% bekleniyor, %actual_type% alındı        |
| Ukrainian              | Недійсний тип елемента для %property% в %className%: очікується %expected%, отримано %actual_type%         |
| Chinese (Simplified)   | %className%中%property%的项目类型无效：期望%expected%，得到%actual_type%                                   |

### `exception.serialization.missing_required_constructor_parameter`

| Locale                 | Translation                                                                                       |
| ---------------------- | ------------------------------------------------------------------------------------------------- |
| German                 | Erforderlicher Konstruktorparameter &#039;%paramName%&#039; für Klasse %className% fehlt          |
| English                | Missing required constructor parameter &quot;%paramName%&quot; for class %className%              |
| Spanish                | Falta el parámetro requerido del constructor &quot;%paramName%&quot; para la clase %className%    |
| French                 | Paramètre de constructeur requis manquant &quot;%paramName%&quot; pour la classe %className%      |
| Italian                | Parametro del costruttore obbligatorio &quot;%paramName%&quot; mancante per la classe %className% |
| Japanese               | クラス%className%の必須コンストラクターパラメーター「%paramName%」がありません                    |
| Korean                 | 클래스 %className%의 필수 생성자 매개변수 &quot;%paramName%&quot;이 누락되었습니다                |
| Dutch                  | Ontbrekende vereiste constructor parameter &quot;%paramName%&quot; voor klasse %className%        |
| Portuguese (Brazilian) | Parâmetro obrigatório do construtor &quot;%paramName%&quot; faltando para classe %className%      |
| Russian                | Отсутствует обязательный параметр конструктора &quot;%paramName%&quot; для класса %className%     |
| Swedish                | Saknas obligatorisk konstruktorparameter &quot;%paramName%&quot; för klass %className%            |
| Turkish                | %className% sınıfı için gerekli yapıcı parametresi &quot;%paramName%&quot; eksik                  |
| Ukrainian              | Відсутній обов&#039;язковий параметр конструктора &#039;%paramName%&#039; для класу %className%   |
| Chinese (Simplified)   | 类%className%缺少必需的构造函数参数&quot;%paramName%&quot;                                        |

### `exception.serialization.response`

| Locale                 | Translation                                                       |
| ---------------------- | ----------------------------------------------------------------- |
| German                 | Serialisierung/Deserialisierung der Antwortdaten fehlgeschlagen   |
| English                | Failed to serialize/deserialize response data                     |
| Spanish                | No se pudieron serializar/deserializar los datos de respuesta     |
| French                 | Échec de la sérialisation/désérialisation des données de réponse  |
| Italian                | Fallita la serializzazione/deserializzazione dei dati di risposta |
| Japanese               | レスポンスデータのシリアライズ/デシリアライズに失敗しました       |
| Korean                 | 응답 데이터 직렬화/역직렬화에 실패했습니다                        |
| Dutch                  | Mislukt om responsdata te serialiseren/deserialiseren             |
| Portuguese (Brazilian) | Falha ao serializar/deserializar dados de resposta                |
| Russian                | Не удалось сериализовать/десериализовать данные ответа            |
| Swedish                | Misslyckades med att serialisera/deserialisera svarsdata          |
| Turkish                | Yanıt verilerini serileştirme/deserileştirme başarısız            |
| Ukrainian              | Не вдалося серіалізувати/десеріалізувати дані відповіді           |
| Chinese (Simplified)   | 序列化/反序列化响应数据失败                                       |

### `exception.serialization.undefined_item_type`

| Locale                 | Translation                                                   |
| ---------------------- | ------------------------------------------------------------- |
| German                 | Elementtyp ist für %className% nicht definiert                |
| English                | Item type is not defined for %className%                      |
| Spanish                | El tipo de elemento no está definido para %className%         |
| French                 | Le type d&#039;élément n&#039;est pas défini pour %className% |
| Italian                | Tipo di elemento non definito per %className%                 |
| Japanese               | %className%のアイテムタイプが定義されていません               |
| Korean                 | %className%의 항목 타입이 정의되지 않았습니다                 |
| Dutch                  | Itemtype is niet gedefinieerd voor %className%                |
| Portuguese (Brazilian) | Tipo de item não está definido para %className%               |
| Russian                | Тип элемента не определен для %className%                     |
| Swedish                | Objekttyp är inte definierad för %className%                  |
| Turkish                | %className% için öğe türü tanımlanmamış                       |
| Ukrainian              | Тип елемента не визначений для %className%                    |
| Chinese (Simplified)   | %className%的项目类型未定义                                   |

### `service.authorization_not_available`

| Locale                 | Translation                                |
| ---------------------- | ------------------------------------------ |
| German                 | Autorisierungsservice nicht verfügbar      |
| English                | Authorization service not available        |
| Spanish                | Servicio de autorización no disponible     |
| French                 | Service d&#039;autorisation non disponible |
| Italian                | Servizio di autorizzazione non disponibile |
| Japanese               | 認可サービスが利用できません               |
| Korean                 | 인가 서비스를 사용할 수 없습니다           |
| Dutch                  | Autorisatieservice niet beschikbaar        |
| Portuguese (Brazilian) | Serviço de autorização não disponível      |
| Russian                | Служба авторизации недоступна              |
| Swedish                | Auktoriseringstjänst inte tillgänglig      |
| Turkish                | Yetkilendirme hizmeti kullanılamıyor       |
| Ukrainian              | Служба авторизації недоступна              |
| Chinese (Simplified)   | 授权服务不可用                             |

### `service.http_not_available`

| Locale                 | Translation                      |
| ---------------------- | -------------------------------- |
| German                 | HTTP-Service nicht verfügbar     |
| English                | HTTP service not available       |
| Spanish                | Servicio HTTP no disponible      |
| French                 | Service HTTP non disponible      |
| Italian                | Servizio HTTP non disponibile    |
| Japanese               | HTTPサービスが利用できません     |
| Korean                 | HTTP 서비스를 사용할 수 없습니다 |
| Dutch                  | HTTP-service niet beschikbaar    |
| Portuguese (Brazilian) | Serviço HTTP não disponível      |
| Russian                | HTTP сервис недоступен           |
| Swedish                | HTTP-tjänst inte tillgänglig     |
| Turkish                | HTTP hizmeti kullanılamıyor      |
| Ukrainian              | HTTP сервіс недоступний          |
| Chinese (Simplified)   | HTTP服务不可用                   |

### `service.schema_validator_not_available`

| Locale                 | Translation                          |
| ---------------------- | ------------------------------------ |
| German                 | Schema-Validator nicht verfügbar     |
| English                | Schema validator not available       |
| Spanish                | Validador de esquema no disponible   |
| French                 | Validateur de schéma non disponible  |
| Italian                | Validatore schema non disponibile    |
| Japanese               | スキーマバリデーターが利用できません |
| Korean                 | 스키마 검증기를 사용할 수 없습니다   |
| Dutch                  | Schema-validator niet beschikbaar    |
| Portuguese (Brazilian) | Validador de schema não disponível   |
| Russian                | Валидатор схемы недоступен           |
| Swedish                | Schemavalidator inte tillgänglig     |
| Turkish                | Şema doğrulayıcı kullanılamıyor      |
| Ukrainian              | Валідатор схеми недоступний          |
| Chinese (Simplified)   | 模式验证器不可用                     |

### `service.store_repository_not_available`

| Locale                 | Translation                          |
| ---------------------- | ------------------------------------ |
| German                 | Store-Repository nicht verfügbar     |
| English                | Store repository not available       |
| Spanish                | Repositorio de almacén no disponible |
| French                 | Dépôt de magasin non disponible      |
| Italian                | Repository store non disponibile     |
| Japanese               | ストアリポジトリが利用できません     |
| Korean                 | 스토어 저장소를 사용할 수 없습니다   |
| Dutch                  | Store-repository niet beschikbaar    |
| Portuguese (Brazilian) | Repositório de store não disponível  |
| Russian                | Репозиторий хранилища недоступен     |
| Swedish                | Butiks-repository inte tillgängligt  |
| Turkish                | Mağaza deposu kullanılamıyor         |
| Ukrainian              | Репозиторій сховища недоступний      |
| Chinese (Simplified)   | 存储仓库不可用                       |

### `service.tuple_filter_not_available`

| Locale                 | Translation                                |
| ---------------------- | ------------------------------------------ |
| German                 | Tupel-Filter-Service nicht verfügbar       |
| English                | Tuple filter service not available         |
| Spanish                | Servicio de filtro de tuplas no disponible |
| French                 | Service de filtre de tuple non disponible  |
| Italian                | Servizio filtro tuple non disponibile      |
| Japanese               | タプルフィルターサービスが利用できません   |
| Korean                 | 튜플 필터 서비스를 사용할 수 없습니다      |
| Dutch                  | Tuple-filterservice niet beschikbaar       |
| Portuguese (Brazilian) | Serviço de filtro de tupla não disponível  |
| Russian                | Служба фильтра кортежей недоступна         |
| Swedish                | Tupel-filtertjänst inte tillgänglig        |
| Turkish                | Tuple filtre hizmeti kullanılamıyor        |
| Ukrainian              | Служба фільтра кортежів недоступна         |
| Chinese (Simplified)   | 元组过滤器服务不可用                       |

### `service.tuple_repository_not_available`

| Locale                 | Translation                         |
| ---------------------- | ----------------------------------- |
| German                 | Tupel-Repository nicht verfügbar    |
| English                | Tuple repository not available      |
| Spanish                | Repositorio de tuplas no disponible |
| French                 | Dépôt de tuple non disponible       |
| Italian                | Repository tuple non disponibile    |
| Japanese               | タプルリポジトリが利用できません    |
| Korean                 | 튜플 저장소를 사용할 수 없습니다    |
| Dutch                  | Tuple-repository niet beschikbaar   |
| Portuguese (Brazilian) | Repositório de tupla não disponível |
| Russian                | Репозиторий кортежей недоступен     |
| Swedish                | Tupel-repository inte tillgängligt  |
| Turkish                | Tuple deposu kullanılamıyor         |
| Ukrainian              | Репозиторій кортежів недоступний    |
| Chinese (Simplified)   | 元组仓库不可用                      |

### `store.name_required`

| Locale                 | Translation                                                |
| ---------------------- | ---------------------------------------------------------- |
| German                 | Store-Name ist erforderlich und darf nicht leer sein       |
| English                | Store name is required and cannot be empty                 |
| Spanish                | El nombre del almacén es requerido y no puede estar vacío  |
| French                 | Le nom du magasin est requis et ne peut pas être vide      |
| Italian                | Il nome dello store è obbligatorio e non può essere vuoto  |
| Japanese               | ストア名は必須で、空にすることはできません                 |
| Korean                 | 스토어 이름은 필수이며 비어있을 수 없습니다                |
| Dutch                  | Storenaam is vereist en kan niet leeg zijn                 |
| Portuguese (Brazilian) | Nome do store é obrigatório e não pode estar vazio         |
| Russian                | Имя хранилища обязательно и не может быть пустым           |
| Swedish                | Butiksnamn krävs och kan inte vara tomt                    |
| Turkish                | Mağaza adı gereklidir ve boş olamaz                        |
| Ukrainian              | Ім&#039;я сховища обов&#039;язкове і не може бути порожнім |
| Chinese (Simplified)   | 存储名称是必需的，不能为空                                 |

### `store.name_too_long`

| Locale                 | Translation                                                                          |
| ---------------------- | ------------------------------------------------------------------------------------ |
| German                 | Store-Name überschreitet maximale Länge von %d Zeichen (bereitgestellt: %d)          |
| English                | Store name exceeds maximum length of %d characters (provided: %d)                    |
| Spanish                | El nombre del almacén excede la longitud máxima de %d caracteres (proporcionado: %d) |
| French                 | Le nom du magasin dépasse la longueur maximale de %d caractères (fourni : %d)        |
| Italian                | Il nome dello store supera la lunghezza massima di %d caratteri (forniti: %d)        |
| Japanese               | ストア名が最大長%d文字を超えています（提供された文字数: %d）                         |
| Korean                 | 스토어 이름이 최대 길이 %d자를 초과했습니다 (제공됨: %d)                             |
| Dutch                  | Storenaam overschrijdt maximale lengte van %d karakters (verstrekt: %d)              |
| Portuguese (Brazilian) | Nome do store excede comprimento máximo de %d caracteres (fornecido: %d)             |
| Russian                | Имя хранилища превышает максимальную длину в %d символов (предоставлено: %d)         |
| Swedish                | Butiksnamn överstiger maximal längd på %d tecken (tillhandahållet: %d)               |
| Turkish                | Mağaza adı %d karakter maksimum uzunluğunu aşıyor (sağlanan: %d)                     |
| Ukrainian              | Ім&#039;я сховища перевищує максимальну довжину %d символів (надано: %d)             |
| Chinese (Simplified)   | 存储名称超过最大长度%d个字符（提供：%d）                                             |

### `store.not_found`

| Locale                 | Translation                           |
| ---------------------- | ------------------------------------- |
| German                 | Store %s wurde nicht gefunden         |
| English                | Store %s was not found                |
| Spanish                | No se encontró el almacén %s          |
| French                 | Le magasin %s n&#039;a pas été trouvé |
| Italian                | Store %s non trovato                  |
| Japanese               | ストア%sが見つかりませんでした        |
| Korean                 | 스토어 %s를 찾을 수 없습니다          |
| Dutch                  | Store %s niet gevonden                |
| Portuguese (Brazilian) | Store %s não foi encontrado           |
| Russian                | Хранилище %s не найдено               |
| Swedish                | Butik %s hittades inte                |
| Turkish                | Mağaza %s bulunamadı                  |
| Ukrainian              | Сховище %s не знайдено                |
| Chinese (Simplified)   | 未找到存储%s                          |

### `translation.file_not_found`

| Locale                 | Translation                                     |
| ---------------------- | ----------------------------------------------- |
| German                 | Übersetzungsdatei nicht gefunden: %resource%    |
| English                | Translation file not found: %resource%          |
| Spanish                | Archivo de traducción no encontrado: %resource% |
| French                 | Fichier de traduction non trouvé : %resource%   |
| Italian                | File di traduzione non trovato: %resource%      |
| Japanese               | 翻訳ファイルが見つかりません: %resource%        |
| Korean                 | 번역 파일을 찾을 수 없습니다: %resource%        |
| Dutch                  | Vertaalbestand niet gevonden: %resource%        |
| Portuguese (Brazilian) | Arquivo de tradução não encontrado: %resource%  |
| Russian                | Файл перевода не найден: %resource%             |
| Swedish                | Översättningsfil hittades inte: %resource%      |
| Turkish                | Çeviri dosyası bulunamadı: %resource%           |
| Ukrainian              | Файл перекладу не знайдено: %resource%          |
| Chinese (Simplified)   | 未找到翻译文件：%resource%                      |

### `translation.unsupported_format`

| Locale                 | Translation                                              |
| ---------------------- | -------------------------------------------------------- |
| German                 | Nicht unterstütztes Übersetzungsdateiformat: %format%    |
| English                | Unsupported translation file format: %format%            |
| Spanish                | Formato de archivo de traducción no compatible: %format% |
| French                 | Format de fichier de traduction non supporté : %format%  |
| Italian                | Formato del file di traduzione non supportato: %format%  |
| Japanese               | サポートされていない翻訳ファイル形式です: %format%       |
| Korean                 | 지원되지 않는 번역 파일 형식: %format%                   |
| Dutch                  | Niet ondersteund vertaalbestandformaat: %format%         |
| Portuguese (Brazilian) | Formato de arquivo de tradução não suportado: %format%   |
| Russian                | Неподдерживаемый формат файла перевода: %format%         |
| Swedish                | Ostödd översättningsfilformat: %format%                  |
| Turkish                | Desteklenmeyen çeviri dosya formatı: %format%            |
| Ukrainian              | Непідтримуваний формат файлу перекладу: %format%         |
| Chinese (Simplified)   | 不支持的翻译文件格式：%format%                           |

### `tuple.not_found`

| Locale                 | Translation                                                                           |
| ---------------------- | ------------------------------------------------------------------------------------- |
| German                 | Tupel %user% %relation% %object% existiert nicht; es wurde nichts gelöscht            |
| English                | Tuple %user% %relation% %object% does not exist; nothing was deleted                  |
| Spanish                | La tupla %user% %relation% %object% no existe; no se eliminó nada                     |
| French                 | Le tuple %user% %relation% %object% n&#039;existe pas ; rien n&#039;a été supprimé    |
| Italian                | La tupla %user% %relation% %object% non esiste; non è stato eliminato nulla           |
| Japanese               | タプル %user% %relation% %object% は存在しません。何も削除されていません              |
| Korean                 | 튜플 %user% %relation% %object%이(가) 존재하지 않습니다. 아무것도 삭제되지 않았습니다 |
| Dutch                  | Tuple %user% %relation% %object% bestaat niet; er is niets verwijderd                 |
| Portuguese (Brazilian) | A tupla %user% %relation% %object% não existe; nada foi excluído                      |
| Russian                | Кортеж %user% %relation% %object% не существует; ничего не удалено                    |
| Swedish                | Tupeln %user% %relation% %object% finns inte; inget togs bort                         |
| Turkish                | Tuple %user% %relation% %object% mevcut değil; hiçbir şey silinmedi                   |
| Ukrainian              | Кортеж %user% %relation% %object% не існує; нічого не видалено                        |
| Chinese (Simplified)   | 元组 %user% %relation% %object% 不存在；未删除任何内容                                |

### `tuple_operation.delete.description`

| Locale                 | Translation                                                                                     |
| ---------------------- | ----------------------------------------------------------------------------------------------- |
| German                 | Entfernt ein vorhandenes Beziehungstupel, widerruft Berechtigungen oder entfernt Beziehungen    |
| English                | Removes an existing relationship tuple, revoking permissions or removing relationships          |
| Spanish                | Elimina una tupla de relación existente, revocando permisos o eliminando relaciones             |
| French                 | Supprime un tuple de relation existant, révoquant des permissions ou supprimant des relations   |
| Italian                | Rimuove una tupla di relazione esistente, revocando permessi o rimuovendo relazioni             |
| Japanese               | 既存の関係タプルを削除し、権限を取り消すか関係を削除します                                      |
| Korean                 | 기존 관계 튜플을 제거하여 권한을 취소하거나 관계를 삭제합니다                                   |
| Dutch                  | Verwijdert een bestaande relatietuple, trekt machtigingen in of verwijdert relaties             |
| Portuguese (Brazilian) | Remove uma tupla de relacionamento existente, revogando permissões ou removendo relacionamentos |
| Russian                | Удаляет существующий кортеж отношений, отзывая разрешения или удаляя отношения                  |
| Swedish                | Tar bort en befintlig relationstupel, återkallar behörigheter eller tar bort relationer         |
| Turkish                | Mevcut bir ilişki tuple kaldırır, izinleri iptal eder veya ilişkileri siler                     |
| Ukrainian              | Видаляє існуючий кортеж відношень, відкликаючи дозволи або видаляючи відношення                 |
| Chinese (Simplified)   | 删除现有的关系元组，撤销权限或移除关系                                                          |

### `tuple_operation.write.description`

| Locale                 | Translation                                                                                       |
| ---------------------- | ------------------------------------------------------------------------------------------------- |
| German                 | Fügt ein neues Beziehungstupel hinzu, gewährt Berechtigungen oder stellt Beziehungen her          |
| English                | Adds a new relationship tuple, granting permissions or establishing relationships                 |
| Spanish                | Agrega una nueva tupla de relación, otorgando permisos o estableciendo relaciones                 |
| French                 | Ajoute un nouveau tuple de relation, accordant des permissions ou établissant des relations       |
| Italian                | Aggiunge una nuova tupla di relazione, concedendo permessi o stabilendo relazioni                 |
| Japanese               | 新しい関係タプルを追加し、権限を付与するか関係を確立します                                        |
| Korean                 | 새로운 관계 튜플을 추가하여 권한을 부여하거나 관계를 설정합니다                                   |
| Dutch                  | Voegt een nieuwe relatietuple toe, verleent machtigingen of vestigt relaties                      |
| Portuguese (Brazilian) | Adiciona uma nova tupla de relacionamento, concedendo permissões ou estabelecendo relacionamentos |
| Russian                | Добавляет новый кортеж отношений, предоставляя разрешения или устанавливая отношения              |
| Swedish                | Lägger till en ny relationstupel, beviljar behörigheter eller etablerar relationer                |
| Turkish                | Yeni bir ilişki tuple ekler, izinler verir veya ilişkiler kurar                                   |
| Ukrainian              | Додає новий кортеж відношень, надаючи дозволи або встановлюючи відношення                         |
| Chinese (Simplified)   | 添加新的关系元组，授予权限或建立关系                                                              |

### `tuple.write_delete_conflict`

| Locale                 | Translation                                                                                                                                                                                      |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| German                 | %user% %relation% %object% wird in dieser Anfrage sowohl geschrieben als auch gelöscht, mit unterschiedlichen Bedingungen. Löschen Sie es in einer Anfrage und schreiben Sie es in der nächsten. |
| English                | %user% %relation% %object% is both written and deleted in this request, with different conditions. Delete it in one request and write it in the next.                                            |
| Spanish                | %user% %relation% %object% se escribe y se elimina en esta solicitud, con condiciones distintas. Elimínalo en una solicitud y escríbelo en la siguiente.                                         |
| French                 | %user% %relation% %object% est à la fois écrit et supprimé dans cette requête, avec des conditions différentes. Supprimez-le dans une requête et écrivez-le dans la suivante.                    |
| Italian                | %user% %relation% %object% viene sia scritto sia eliminato in questa richiesta, con condizioni diverse. Eliminalo in una richiesta e scrivilo in quella successiva.                              |
| Japanese               | %user% %relation% %object% は、このリクエストで異なる条件により書き込みと削除の両方が行われています。1つのリクエストで削除し、次のリクエストで書き込んでください。                               |
| Korean                 | %user% %relation% %object%이(가) 이 요청에서 서로 다른 조건으로 쓰기와 삭제가 모두 수행됩니다. 한 요청에서 삭제하고 다음 요청에서 쓰세요.                                                        |
| Dutch                  | %user% %relation% %object% wordt in dit verzoek zowel geschreven als verwijderd, met verschillende condities. Verwijder het in het ene verzoek en schrijf het in het volgende.                   |
| Portuguese (Brazilian) | %user% %relation% %object% é gravado e excluído nesta solicitação, com condições diferentes. Exclua-o em uma solicitação e grave-o na seguinte.                                                  |
| Russian                | %user% %relation% %object% в этом запросе одновременно записывается и удаляется, с разными условиями. Удалите его в одном запросе, а запишите в следующем.                                       |
| Swedish                | %user% %relation% %object% både skrivs och tas bort i den här begäran, med olika villkor. Ta bort det i en begäran och skriv det i nästa.                                                        |
| Turkish                | %user% %relation% %object% bu istekte farklı koşullarla hem yazılıyor hem de siliniyor. Bir istekte silin ve sonrakinde yazın.                                                                   |
| Ukrainian              | %user% %relation% %object% у цьому запиті водночас записується й видаляється, з різними умовами. Видаліть його в одному запиті, а запишіть у наступному.                                         |
| Chinese (Simplified)   | %user% %relation% %object% 在此请求中既被写入又被删除，且条件不同。请在一个请求中删除它，并在下一个请求中写入。                                                                                  |

### `tuple.written_twice`

| Locale                 | Translation                                                                                                                            |
| ---------------------- | -------------------------------------------------------------------------------------------------------------------------------------- |
| German                 | %user% %relation% %object% wird in dieser Anfrage zweimal geschrieben, mit unterschiedlichen Bedingungen. Schreiben Sie es nur einmal. |
| English                | %user% %relation% %object% is written twice in this request, with different conditions. Write it once.                                 |
| Spanish                | %user% %relation% %object% se escribe dos veces en esta solicitud, con condiciones distintas. Escríbelo una sola vez.                  |
| French                 | %user% %relation% %object% est écrit deux fois dans cette requête, avec des conditions différentes. Écrivez-le une seule fois.         |
| Italian                | %user% %relation% %object% viene scritto due volte in questa richiesta, con condizioni diverse. Scrivilo una sola volta.               |
| Japanese               | %user% %relation% %object% は、このリクエストで異なる条件により2回書き込まれています。1回だけ書き込んでください。                      |
| Korean                 | %user% %relation% %object%이(가) 이 요청에서 서로 다른 조건으로 두 번 쓰입니다. 한 번만 쓰세요.                                        |
| Dutch                  | %user% %relation% %object% wordt in dit verzoek twee keer geschreven, met verschillende condities. Schrijf het één keer.               |
| Portuguese (Brazilian) | %user% %relation% %object% é gravado duas vezes nesta solicitação, com condições diferentes. Grave-o uma única vez.                    |
| Russian                | %user% %relation% %object% в этом запросе записывается дважды, с разными условиями. Запишите его один раз.                             |
| Swedish                | %user% %relation% %object% skrivs två gånger i den här begäran, med olika villkor. Skriv det en gång.                                  |
| Turkish                | %user% %relation% %object% bu istekte farklı koşullarla iki kez yazılıyor. Bir kez yazın.                                              |
| Ukrainian              | %user% %relation% %object% у цьому запиті записується двічі, з різними умовами. Запишіть його один раз.                                |
| Chinese (Simplified)   | %user% %relation% %object% 在此请求中以不同条件被写入两次。请只写入一次。                                                              |

### `yaml.cannot_read_file`

| Locale                 | Translation                                 |
| ---------------------- | ------------------------------------------- |
| German                 | Datei kann nicht gelesen werden: %filename% |
| English                | Cannot read file: %filename%                |
| Spanish                | No se puede leer el archivo: %filename%     |
| French                 | Impossible de lire le fichier : %filename%  |
| Italian                | Impossibile leggere il file: %filename%     |
| Japanese               | ファイルを読み取れません: %filename%        |
| Korean                 | 파일을 읽을 수 없습니다: %filename%         |
| Dutch                  | Kan bestand niet lezen: %filename%          |
| Portuguese (Brazilian) | Não é possível ler arquivo: %filename%      |
| Russian                | Невозможно прочитать файл: %filename%       |
| Swedish                | Kan inte läsa fil: %filename%               |
| Turkish                | Dosya okunamıyor: %filename%                |
| Ukrainian              | Неможливо прочитати файл: %filename%        |
| Chinese (Simplified)   | 无法读取文件：%filename%                    |

### `yaml.file_does_not_exist`

| Locale                 | Translation                               |
| ---------------------- | ----------------------------------------- |
| German                 | Datei existiert nicht: %filename%         |
| English                | File does not exist: %filename%           |
| Spanish                | El archivo no existe: %filename%          |
| French                 | Le fichier n&#039;existe pas : %filename% |
| Italian                | Il file non esiste: %filename%            |
| Japanese               | ファイルが存在しません: %filename%        |
| Korean                 | 파일이 존재하지 않습니다: %filename%      |
| Dutch                  | Bestand bestaat niet: %filename%          |
| Portuguese (Brazilian) | Arquivo não existe: %filename%            |
| Russian                | Файл не существует: %filename%            |
| Swedish                | Filen existerar inte: %filename%          |
| Turkish                | Dosya mevcut değil: %filename%            |
| Ukrainian              | Файл не існує: %filename%                 |
| Chinese (Simplified)   | 文件不存在：%filename%                    |

### `yaml.invalid_structure`

| Locale                 | Translation                                         |
| ---------------------- | --------------------------------------------------- |
| German                 | Ungültige YAML-Struktur in Zeile %line_number%      |
| English                | Invalid YAML structure on line %line_number%        |
| Spanish                | Estructura YAML inválida en la línea %line_number%  |
| French                 | Structure YAML invalide à la ligne %line_number%    |
| Italian                | Struttura YAML non valida alla riga %line_number%   |
| Japanese               | 行%line_number%のYAML構造が無効です                 |
| Korean                 | %line_number%번째 줄의 YAML 구조가 잘못되었습니다   |
| Dutch                  | Ongeldige YAML-structuur op regel %line_number%     |
| Portuguese (Brazilian) | Estrutura YAML inválida na linha %line_number%      |
| Russian                | Недопустимая структура YAML на строке %line_number% |
| Swedish                | Ogiltig YAML-struktur på rad %line_number%          |
| Turkish                | %line_number% satırında geçersiz YAML yapısı        |
| Ukrainian              | Недійсна структура YAML на рядку %line_number%      |
| Chinese (Simplified)   | 第%line_number%行YAML结构无效                       |

### `yaml.invalid_syntax_empty_key`

| Locale                 | Translation                                                      |
| ---------------------- | ---------------------------------------------------------------- |
| German                 | Ungültige YAML-Syntax in Zeile %line_number%: leerer Schlüssel   |
| English                | Invalid YAML syntax on line %line_number%: empty key             |
| Spanish                | Sintaxis YAML inválida en la línea %line_number%: clave vacía    |
| French                 | Syntaxe YAML invalide à la ligne %line_number% : clé vide        |
| Italian                | Sintassi YAML non valida alla riga %line_number%: chiave vuota   |
| Japanese               | 行%line_number%のYAML構文が無効です: キーが空です                |
| Korean                 | %line_number%번째 줄의 YAML 구문이 잘못되었습니다: 빈 키         |
| Dutch                  | Ongeldige YAML-syntaxis op regel %line_number%: lege sleutel     |
| Portuguese (Brazilian) | Sintaxe YAML inválida na linha %line_number%: chave vazia        |
| Russian                | Недопустимый синтаксис YAML на строке %line_number%: пустой ключ |
| Swedish                | Ogiltig YAML-syntax på rad %line_number%: tom nyckel             |
| Turkish                | %line_number% satırında geçersiz YAML sözdizimi: boş anahtar     |
| Ukrainian              | Недійсний синтаксис YAML на рядку %line_number%: порожній ключ   |
| Chinese (Simplified)   | 第%line_number%行YAML语法无效：空键                              |

### `yaml.invalid_syntax_missing_colon`

| Locale                 | Translation                                                                |
| ---------------------- | -------------------------------------------------------------------------- |
| German                 | Ungültige YAML-Syntax in Zeile %line_number%: fehlender Doppelpunkt        |
| English                | Invalid YAML syntax on line %line_number%: missing colon                   |
| Spanish                | Sintaxis YAML inválida en la línea %line_number%: falta dos puntos         |
| French                 | Syntaxe YAML invalide à la ligne %line_number% : deux-points manquants     |
| Italian                | Sintassi YAML non valida alla riga %line_number%: due punti mancanti       |
| Japanese               | 行%line_number%のYAML構文が無効です: コロンがありません                    |
| Korean                 | %line_number%번째 줄의 YAML 구문이 잘못되었습니다: 콜론 누락               |
| Dutch                  | Ongeldige YAML-syntaxis op regel %line_number%: ontbrekende dubbele punt   |
| Portuguese (Brazilian) | Sintaxe YAML inválida na linha %line_number%: dois pontos faltando         |
| Russian                | Недопустимый синтаксис YAML на строке %line_number%: отсутствует двоеточие |
| Swedish                | Ogiltig YAML-syntax på rad %line_number%: saknar kolon                     |
| Turkish                | %line_number% satırında geçersiz YAML sözdizimi: iki nokta eksik           |
| Ukrainian              | Недійсний синтаксис YAML на рядку %line_number%: відсутня двокрапка        |
| Chinese (Simplified)   | 第%line_number%行YAML语法无效：缺少冒号                                    |

### `yaml.invalid_syntax_missing_value`

| Locale                 | Translation                                                               |
| ---------------------- | ------------------------------------------------------------------------- |
| German                 | Ungültige YAML-Syntax in Zeile %line_number%: fehlender Wert              |
| English                | Invalid YAML syntax on line %line_number%: missing value                  |
| Spanish                | Sintaxis YAML inválida en la línea %line_number%: falta valor             |
| French                 | Syntaxe YAML invalide à la ligne %line_number% : valeur manquante         |
| Italian                | Sintassi YAML non valida alla riga %line_number%: valore mancante         |
| Japanese               | 行%line_number%のYAML構文が無効です: 値がありません                       |
| Korean                 | %line_number%번째 줄의 YAML 구문이 잘못되었습니다: 값 누락                |
| Dutch                  | Ongeldige YAML-syntaxis op regel %line_number%: ontbrekende waarde        |
| Portuguese (Brazilian) | Sintaxe YAML inválida na linha %line_number%: valor faltando              |
| Russian                | Недопустимый синтаксис YAML на строке %line_number%: отсутствует значение |
| Swedish                | Ogiltig YAML-syntax på rad %line_number%: saknar värde                    |
| Turkish                | %line_number% satırında geçersiz YAML sözdizimi: değer eksik              |
| Ukrainian              | Недійсний синтаксис YAML на рядку %line_number%: відсутнє значення        |
| Chinese (Simplified)   | 第%line_number%行YAML语法无效：缺少值                                     |

## Methods

### key

```php
public function key(): string

```

Get the translation key for this message.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Messages.php#L593)

#### Returns

`string`
