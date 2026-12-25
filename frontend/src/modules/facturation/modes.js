// Modes de paiement acceptés par la caisse (mêmes codes que Paiement::MODES côté API).
export const MODES = [['ESPECES', 'Espèces'], ['CARTE', 'Carte bancaire'], ['VIREMENT', 'Virement'], ['CHEQUE', 'Chèque']]
export const libelleMode = (m) => MODES.find(([c]) => c === m)?.[1] ?? m
