const fcfaFormatter = new Intl.NumberFormat('fr-FR')

export function formatFcfa(amount) {
  return `${fcfaFormatter.format(amount)} FCFA`
}