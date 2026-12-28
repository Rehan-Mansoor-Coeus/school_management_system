import { useTimesheetI18n } from '../hooks/useTimesheetI18n'

const en = {
  delete: 'Delete',
  cancel: 'Cancel',
  deleting: 'Deleting…',
  actions: 'Actions',
  failed: 'Unable to delete this record.',
  typeToConfirm: 'Type {value} to confirm',
  institutionTitle: 'Delete institution',
  institutionBody:
    'This permanently deletes {name} and all of its users, students, staff, academic records and settings. This cannot be undone.',
  institutionDeleted: 'Institution deleted permanently.',
  userTitle: 'Delete user',
  userBody: 'This permanently deletes {name} and their linked profile. This cannot be undone.',
  userDeleted: 'User deleted permanently.',
  requestTitle: 'Delete institution request',
  requestBody: 'This permanently deletes the registration request from {name}. This cannot be undone.',
  requestDeleted: 'Institution request deleted.',
  planTitle: 'Delete license plan',
  planBody: 'This permanently deletes the license plan {name}. Plans assigned to an institution cannot be deleted.',
  planDeleted: 'License plan deleted.',
  allUsers: 'All users',
  user: 'User',
  searchUsers: 'Search by name, email or username',
  limited: 'Showing up to 200 users. Use search to narrow the list.',
  manageUsers: 'Manage users',
}

const fr: typeof en = {
  delete: 'Supprimer',
  cancel: 'Annuler',
  deleting: 'Suppression…',
  actions: 'Actions',
  failed: 'Impossible de supprimer cet élément.',
  typeToConfirm: 'Saisissez {value} pour confirmer',
  institutionTitle: "Supprimer l'établissement",
  institutionBody:
    "Cette action supprime définitivement {name} ainsi que tous ses utilisateurs, étudiants, membres du personnel, dossiers académiques et paramètres. Elle est irréversible.",
  institutionDeleted: 'Établissement supprimé définitivement.',
  userTitle: "Supprimer l'utilisateur",
  userBody: 'Cette action supprime définitivement {name} et son profil associé. Elle est irréversible.',
  userDeleted: 'Utilisateur supprimé définitivement.',
  requestTitle: "Supprimer la demande d'établissement",
  requestBody: "Cette action supprime définitivement la demande d'inscription de {name}. Elle est irréversible.",
  requestDeleted: "Demande d'établissement supprimée.",
  planTitle: 'Supprimer le forfait de licence',
  planBody:
    'Cette action supprime définitivement le forfait {name}. Les forfaits attribués à un établissement ne peuvent pas être supprimés.',
  planDeleted: 'Forfait de licence supprimé.',
  allUsers: 'Tous les utilisateurs',
  user: 'Utilisateur',
  searchUsers: "Rechercher par nom, e-mail ou nom d'utilisateur",
  limited: 'Jusqu’à 200 utilisateurs affichés. Utilisez la recherche pour affiner la liste.',
  manageUsers: 'Gérer les utilisateurs',
}

export function useDeletionText() {
  const { locale } = useTimesheetI18n()
  return (key: keyof typeof en, vars: Record<string, string> = {}) => {
    const dict = locale === 'fr' ? fr : en
    return Object.entries(vars).reduce((text, [name, value]) => text.split(`{${name}}`).join(value), dict[key])
  }
}
