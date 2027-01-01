/**
 * The check every build runs on its output (packages/admin, packages/booking, packages/blocks).
 *
 * Unbound helpers. The admin app calls its stores, utilities, composables and constants without
 * importing them (unplugin-auto-import adds the imports). A helper whose module is missing stays
 * a bare global call that fails only at run time; outputGuard() fails the build instead. It fails
 * it too when a build constant (AMST_*) was left in the code: nothing defines one here.
 */
// ---------------------------------------------------------------------------------------------
// Free (unbound) identifiers of an ESTree program: names it reads without declaring them.
// ---------------------------------------------------------------------------------------------

const declare = (pattern, scope) => {
  if (!pattern) return
  switch (pattern.type) {
    case 'Identifier':
      scope.names.add(pattern.name)
      break
    case 'ObjectPattern':
      for (const property of pattern.properties)
        declare(property.type === 'RestElement' ? property.argument : property.value, scope)
      break
    case 'ArrayPattern':
      for (const element of pattern.elements) declare(element, scope)
      break
    case 'RestElement':
      declare(pattern.argument, scope)
      break
    case 'AssignmentPattern':
      declare(pattern.left, scope)
      break
  }
}

const isFunction = (node) =>
  node.type === 'FunctionDeclaration' ||
  node.type === 'FunctionExpression' ||
  node.type === 'ArrowFunctionExpression'

// `var` anywhere in a function body belongs to the function's scope.
const hoistVars = (node, scope) => {
  if (!node || typeof node !== 'object') return
  if (Array.isArray(node)) {
    for (const child of node) hoistVars(child, scope)
    return
  }
  if (typeof node.type !== 'string' || isFunction(node)) return
  if (node.type === 'VariableDeclaration' && node.kind === 'var')
    for (const declarator of node.declarations) declare(declarator.id, scope)
  for (const [key, child] of Object.entries(node)) if (key !== 'type') hoistVars(child, scope)
}

// let, const, class and function declarations of a statement list belong to its block.
const hoistLexical = (statements, scope) => {
  for (let statement of statements) {
    if (
      (statement.type === 'ExportNamedDeclaration' ||
        statement.type === 'ExportDefaultDeclaration') &&
      statement.declaration
    )
      statement = statement.declaration
    if (statement.type === 'VariableDeclaration' && statement.kind !== 'var')
      for (const declarator of statement.declarations) declare(declarator.id, scope)
    else if (
      (statement.type === 'FunctionDeclaration' || statement.type === 'ClassDeclaration') &&
      statement.id
    )
      scope.names.add(statement.id.name)
    else if (statement.type === 'ImportDeclaration')
      for (const specifier of statement.specifiers) scope.names.add(specifier.local.name)
  }
}

// Whether an Identifier at parent[key] reads a variable (rather than naming a property or label).
const readsVariable = (parent, key) => {
  switch (parent?.type) {
    case 'MemberExpression':
      return key !== 'property' || parent.computed
    case 'Property':
      return key === 'value' || parent.computed
    case 'MethodDefinition':
    case 'PropertyDefinition':
    case 'AccessorProperty':
      return key !== 'key' || parent.computed
    case 'LabeledStatement':
    case 'BreakStatement':
    case 'ContinueStatement':
    case 'MetaProperty':
    case 'ImportSpecifier':
    case 'ImportDefaultSpecifier':
    case 'ImportNamespaceSpecifier':
    case 'ExportAllDeclaration':
      return false
    case 'ExportSpecifier':
      return key === 'local'
    default:
      return true
  }
}

export const unboundIdentifiers = (program) => {
  const unbound = new Set()
  const scopeOf = (parent) => ({ names: new Set(), parent })
  const isDeclared = (scope, name) => {
    for (let current = scope; current; current = current.parent)
      if (current.names.has(name)) return true
    return false
  }
  const walk = (node, parent, key, scope) => {
    if (!node || typeof node !== 'object') return
    if (Array.isArray(node)) {
      for (const child of node) walk(child, parent, key, scope)
      return
    }
    if (typeof node.type !== 'string') return
    let inner = scope
    switch (node.type) {
      case 'Program':
        inner = scopeOf(null)
        hoistVars(node.body, inner)
        hoistLexical(node.body, inner)
        break
      case 'FunctionDeclaration':
      case 'FunctionExpression':
      case 'ArrowFunctionExpression':
        inner = scopeOf(scope)
        if (node.type === 'FunctionExpression' && node.id) inner.names.add(node.id.name)
        if (node.type !== 'ArrowFunctionExpression') inner.names.add('arguments')
        for (const param of node.params) declare(param, inner)
        if (node.body.type === 'BlockStatement') {
          hoistVars(node.body.body, inner)
          hoistLexical(node.body.body, inner)
          walk(node.params, node, 'params', inner)
          walk(node.body.body, node.body, 'body', inner)
          return
        }
        if (node.type === 'FunctionDeclaration' && node.id) {
          walk(node.params, node, 'params', inner)
          walk(node.body, node, 'body', inner)
          return
        }
        break
      case 'ClassDeclaration':
      case 'ClassExpression':
        inner = scopeOf(scope)
        if (node.id) inner.names.add(node.id.name)
        break
      case 'BlockStatement':
      case 'StaticBlock':
        inner = scopeOf(scope)
        hoistLexical(node.body, inner)
        break
      case 'ForStatement':
      case 'ForInStatement':
      case 'ForOfStatement': {
        inner = scopeOf(scope)
        const head = node.init ?? node.left
        if (head?.type === 'VariableDeclaration' && head.kind !== 'var')
          for (const declarator of head.declarations) declare(declarator.id, inner)
        break
      }
      case 'SwitchStatement':
        inner = scopeOf(scope)
        for (const branch of node.cases) hoistLexical(branch.consequent, inner)
        break
      case 'CatchClause':
        inner = scopeOf(scope)
        declare(node.param, inner)
        break
      case 'ImportDeclaration':
      case 'ExportAllDeclaration':
        return
      case 'ExportNamedDeclaration':
        // export { a as b } from './c' re-exports and reads no local variable.
        if (node.source) return
        break
      case 'UnaryExpression':
        // typeof x never throws for an undeclared x: libraries probe optional globals so.
        if (node.operator === 'typeof' && node.argument.type === 'Identifier') return
        break
      case 'Identifier':
        if (readsVariable(parent, key) && !isDeclared(scope, node.name)) unbound.add(node.name)
        return
    }
    for (const [childKey, child] of Object.entries(node)) {
      if (childKey === 'type' || childKey === 'start' || childKey === 'end') continue
      // A declaration's own name is not a read (function f, class C, function expression f).
      if (childKey === 'id' && node.type !== 'VariableDeclarator') continue
      walk(child, node, childKey, inner)
    }
  }
  walk(program, null, null, null)
  return unbound
}

/**
 * Names the admin app uses without importing them: Vue, Vue Router, Pinia and useI18n, and the
 * exports of its src/stores (use…Store), src/utils (util…), src/composables (use…) and
 * src/constants (UPPER_SNAKE_CASE). The output never reads one of them as a global.
 */
export const isAutoImportName = (name, apiNames = new Set()) =>
  apiNames.has(name) ||
  /^(?:use|util)[A-Z]/.test(name) ||
  (/^[A-Z][A-Z0-9]*(?:_[A-Z0-9]+)+$/.test(name) && !name.startsWith('__'))

/** What outputGuard() rejects in one emitted chunk; empty when it may ship. */
export const outputProblems = (code, parse, apiNames) => {
  const problems = []
  const names = [...unboundIdentifiers(parse(code))]
  const constants = names.filter((name) => name.startsWith('AMST_'))
  if (constants.length) problems.push(`reads undefined build constants: ${constants.join(', ')}`)
  const unbound = names.filter(
    (name) => !name.startsWith('AMST_') && isAutoImportName(name, apiNames),
  )
  if (unbound.length)
    problems.push(
      `calls auto-imported names it never imports: ${unbound.sort((a, b) => a.localeCompare(b)).join(', ')}`,
    )
  return problems
}

/** The plugin that fails a build on such a chunk. */
export const outputGuard = ({ apiNames = [] } = {}) => {
  const names = new Set(apiNames)
  return {
    name: 'ameliastay-output-guard',
    apply: 'build',
    enforce: 'post',
    generateBundle(_options, bundle) {
      for (const output of Object.values(bundle)) {
        if (output.type !== 'chunk') continue
        const problems = outputProblems(output.code, (code) => this.parse(code), names)
        if (problems.length) this.error(`${output.fileName}: ${problems.join('; ')}`)
      }
    },
  }
}
