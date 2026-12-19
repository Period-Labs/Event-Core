<?php
declare(strict_types=1);

namespace Period\EventCore;

/** Stable codes of event-core-io/0.1 (docs/event-core-io-contract-spec.md, "Error codes"). */
enum ErrorCode: string
{
    case InvalidValue = 'invalid_value';
    case MissingField = 'missing_field';
    case UnknownField = 'unknown_field';
    case ServerAssignedField = 'server_assigned_field';
    case InvalidTime = 'invalid_time';
    case NatureTimeMismatch = 'nature_time_mismatch';
    case FutureOccurrence = 'future_occurrence';
    case InvalidReference = 'invalid_reference';
    case UnresolvedReference = 'unresolved_reference';
    case RelationConstraint = 'relation_constraint';
    case RelationCycle = 'relation_cycle';
    case RecordConstraint = 'record_constraint';
    case DuplicateId = 'duplicate_id';
    case LimitExceeded = 'limit_exceeded';
    case Unauthenticated = 'unauthenticated';
    case Forbidden = 'forbidden';
    case ActorMismatch = 'actor_mismatch';
    case NotFound = 'not_found';
    case NotConvertible = 'not_convertible';
    case InformationLoss = 'information_loss';
    case Unsupported = 'unsupported';
    case InternalError = 'internal_error';
}
