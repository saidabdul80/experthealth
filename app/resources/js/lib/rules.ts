import type {
    ConditionGroup,
    ConditionLeaf,
    ConditionNode,
    ConditionOperator,
    RuleField,
} from '@/types';

export const OPERATOR_LABELS: Record<ConditionOperator, string> = {
    eq: 'is',
    neq: 'is not',
    in: 'is one of',
    gt: 'is above',
    gte: 'is at least',
    lt: 'is below',
    lte: 'is at most',
    between: 'is between',
    known: 'is recorded',
    missing: 'is not recorded',
};

export function operatorsFor(
    field: RuleField | undefined,
): ConditionOperator[] {
    return field?.type === 'number'
        ? ['gte', 'lte', 'gt', 'lt', 'between', 'eq', 'neq', 'known', 'missing']
        : ['eq', 'neq', 'in', 'known', 'missing'];
}

export function isGroup(node: ConditionNode): node is ConditionGroup {
    return 'all' in node || 'any' in node;
}

export function groupMode(group: ConditionGroup): 'all' | 'any' {
    return 'all' in group ? 'all' : 'any';
}

export function groupChildren(group: ConditionGroup): ConditionNode[] {
    return 'all' in group ? group.all : group.any;
}

export function makeGroup(
    mode: 'all' | 'any',
    children: ConditionNode[],
): ConditionGroup {
    return mode === 'all' ? { all: children } : { any: children };
}

/** A valid starting value whenever the field or comparison changes. */
export function leafFor(
    field: RuleField,
    operator: ConditionOperator,
): ConditionLeaf {
    const single =
        field.type === 'number' ? 0 : (field.options[0] ?? 'positive');

    if (operator === 'known' || operator === 'missing') {
        return { field: field.field, operator };
    }

    if (operator === 'between') {
        return { field: field.field, operator, value: [0, 1] };
    }

    return {
        field: field.field,
        operator,
        value: operator === 'in' ? [single] : single,
    };
}

export function usedFields(node: ConditionNode): string[] {
    return isGroup(node)
        ? [...new Set(groupChildren(node).flatMap(usedFields))]
        : [node.field];
}

/** Keeps the document's field order within each heading. */
export function groupFields(
    fields: RuleField[],
): { group: string; fields: RuleField[] }[] {
    const groups = new Map<string, RuleField[]>();

    for (const field of fields) {
        groups.set(field.group, [...(groups.get(field.group) ?? []), field]);
    }

    return [...groups].map(([group, items]) => ({ group, fields: items }));
}
