<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center">
      <div>
        <h1 class="text-3xl font-bold text-secondary-900">{{ $t('users.user_management') }}</h1>
        <p class="mt-2 text-secondary-600">{{ $t('users.manage_all_users') }}</p>
      </div>
      <button
        @click="openCreateModal"
        class="btn-primary flex items-center"
      >
        <svg class="h-5 w-5 mr-2 rtl:ml-2 rtl:mr-0 rtl:ml-2 rtl:mr-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
        </svg>
        {{ $t('users.add_user') }}
      </button>
    </div>

    <!-- Filters -->
    <div class="bg-white p-6 rounded-lg shadow-sm border border-secondary-200">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div>
          <label for="users-search" class="block text-sm font-medium text-secondary-700 mb-2">
            {{ $t('users.search_users') }}
          </label>
          <input
            id="users-search"
            v-model="searchQuery"
            type="search"
            :placeholder="$t('users.search_users_placeholder')"
            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
            @input="debounceSearch"
          />
        </div>

        <div>
          <label for="users-role" class="block text-sm font-medium text-secondary-700 mb-2">
            {{ $t('users.filter_by_role') }}
          </label>
          <select
            id="users-role"
            v-model="roleFilter"
            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
          >
            <option value="">{{ $t('users.all_roles') }}</option>
            <option v-for="role in assignableRoles" :key="role" :value="role">
              {{ getRoleDisplayName(role) }}
            </option>
          </select>
        </div>

        <div>
          <label for="users-status" class="block text-sm font-medium text-secondary-700 mb-2">
            {{ $t('users.filter_by_status') }}
          </label>
          <select
            id="users-status"
            v-model="statusFilter"
            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
          >
            <option value="">{{ $t('users.all_statuses') }}</option>
            <option value="active">{{ $t('users.active') }}</option>
            <option value="inactive">{{ $t('users.inactive') }}</option>
            <option value="pending">{{ $t('users.pending_verification') }}</option>
          </select>
        </div>

        <div class="flex items-end">
          <button
            type="button"
            :disabled="!hasActiveFilters"
            @click="clearFilters"
            class="w-full px-4 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition-colors font-medium disabled:opacity-50 disabled:cursor-not-allowed"
          >
            {{ $t('common.clear_filters') }}
          </button>
        </div>
      </div>
    </div>

    <!-- Users Table -->
    <div class="bg-white rounded-lg shadow-sm border border-secondary-200">
      <div class="px-6 py-4 border-b border-gray-200">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-4">
            <h3 class="text-lg font-medium text-gray-900">{{ $t('users.users_list') }}</h3>
            <div v-if="selectedUsers.length > 0" class="flex items-center gap-2">
              <span class="text-sm text-gray-600">{{ $t('users.selected_count', { count: selectedUsers.length }) }}</span>
              <button
                @click="clearSelection"
                class="text-xs text-gray-500 hover:text-gray-700"
              >
                {{ $t('common.clear_selection') }}
              </button>
            </div>
          </div>
          <div class="flex items-center gap-2">
            <span class="text-sm text-gray-500">{{ $t('users.total_users') }}: {{ totalUsers }}</span>
            
            <!-- Bulk Actions Dropdown -->
            <div v-if="selectedUsers.length > 0" class="relative bulk-actions-dropdown">
              <button
                @click="showBulkActions = !showBulkActions"
                class="px-3 py-2 text-sm bg-primary-600 text-white rounded-lg hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 transition-colors"
              >
                {{ $t('users.bulk_actions') }}
                <svg class="inline h-4 w-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                </svg>
              </button>
              
              <!-- Bulk Actions Menu -->
              <div v-if="showBulkActions" class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg z-10 border border-gray-200">
                <div class="py-1">
                  <button
                    @click="bulkVerify"
                    class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center"
                  >
                    <svg class="h-4 w-4 mr-2 rtl:ml-2 rtl:mr-0 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    {{ $t('users.verify_selected') }}
                  </button>
                  <button
                    @click="bulkUnverify"
                    class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center"
                  >
                    <svg class="h-4 w-4 mr-2 rtl:ml-2 rtl:mr-0 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    {{ $t('users.unverify_selected') }}
                  </button>
                  <button
                    @click="bulkDelete"
                    class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 flex items-center"
                  >
                    <svg class="h-4 w-4 mr-2 rtl:ml-2 rtl:mr-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                    </svg>
                    {{ $t('users.delete_selected') }}
                  </button>
                  <button
                    @click="openBulkNotifyModal"
                    class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center"
                  >
                    <svg class="h-4 w-4 mr-2 rtl:ml-2 rtl:mr-0 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5zM4 19h6v-6H4v6zM4 5h6V1H4v4zM4 12h6V6H4v6z"></path>
                    </svg>
                    {{ $t('users.notify_selected') }}
                  </button>
                </div>
              </div>
            </div>
            
            <!-- Export/Import Buttons -->
            <div class="relative export-import-dropdown">
              <button
                @click="showExportImport = !showExportImport"
                class="px-3 py-2 text-sm border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 transition-colors"
              >
                {{ $t('users.export_import') }}
                <svg class="inline h-4 w-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                </svg>
              </button>
              
              <!-- Export/Import Menu -->
              <div v-if="showExportImport" class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg z-10 border border-gray-200">
                <div class="py-1">
                  <button
                    @click="exportUsers"
                    class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center"
                  >
                    <svg class="h-4 w-4 mr-2 rtl:ml-2 rtl:mr-0 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    {{ $t('users.export_users') }}
                  </button>
                  <button
                    @click="openImportModal"
                    class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center"
                  >
                    <svg class="h-4 w-4 mr-2 rtl:ml-2 rtl:mr-0 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10"></path>
                    </svg>
                    {{ $t('users.import_users') }}
                  </button>
                </div>
              </div>
            </div>
            
            <button
              @click="loadUsers"
              class="p-2 text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded-lg transition-colors"
              :title="$t('common.refresh')"
            >
              <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
              </svg>
            </button>
          </div>
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full" :aria-busy="loading">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                <input
                  type="checkbox"
                  :checked="selectedUsers.length === filteredUsers.length && filteredUsers.length > 0"
                  :indeterminate="selectedUsers.length > 0 && selectedUsers.length < filteredUsers.length"
                  :aria-label="$t('common.select_all')"
                  @change="toggleSelectAll"
                  class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
                />
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('common.user') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('common.contact') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('common.role') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('users.school') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('common.status') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('users.joined_date') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('common.actions') }}
              </th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
                   <!-- Loading State -->
                   <tr v-if="loading">
                     <td colspan="8" class="px-6 py-12 text-center">
                <div class="flex flex-col items-center justify-center">
                  <svg class="animate-spin h-8 w-8 text-primary-600 mb-4" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                  </svg>
                  <p class="text-gray-500">{{ $t('users.loading_users') }}</p>
                </div>
              </td>
            </tr>

                   <tr v-else-if="filteredUsers.length === 0">
                     <td colspan="8" class="px-6 py-12 text-center">
                <EmptyState
                  :title="hasActiveFilters ? $t('users.no_users_matching_filters') : $t('users.no_users_yet')"
                  :description="hasActiveFilters ? $t('users.no_users_matching_filters_description') : $t('users.no_users_yet_description')"
                >
                  <template #action>
                    <button
                      v-if="hasActiveFilters"
                      type="button"
                      class="btn-secondary"
                      @click="clearFilters"
                    >
                      {{ $t('common.clear_filters') }}
                    </button>
                    <button v-else type="button" class="btn-primary" @click="openCreateModal">
                      {{ $t('users.add_user') }}
                    </button>
                  </template>
                </EmptyState>
              </td>
            </tr>

                   <!-- User Rows -->
                   <tr
                     v-for="user in filteredUsers.filter(u => u !== null)"
                     :key="user?.id || Math.random()"
                     class="hover:bg-gray-50 transition-colors"
                   >
                     <!-- Checkbox -->
                     <td class="px-6 py-4 whitespace-nowrap">
                       <input
                         type="checkbox"
                         :value="user?.id"
                         v-model="selectedUsers"
                         :aria-label="user?.name || $t('users.no_name')"
                         class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
                       />
                     </td>
                     <!-- User Info -->
                     <td class="px-6 py-4 whitespace-nowrap">
                <div class="flex items-center">
                  <div class="h-10 w-10 flex-shrink-0">
                    <div class="h-10 w-10 rounded-full bg-primary-100 flex items-center justify-center">
                      <span class="text-sm font-medium text-primary-600">
                        {{ user?.name?.charAt(0)?.toUpperCase() || '?' }}
                      </span>
                    </div>
                  </div>
                  <div class="ml-4">
                    <div class="text-sm font-medium text-gray-900">{{ user?.name || $t('users.no_name') }}</div>
                    <div class="text-sm text-gray-500">{{ getRoleDisplayName(user?.role) }}</div>
                  </div>
                </div>
              </td>

              <!-- Contact Info -->
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm text-gray-900">{{ user?.email || $t('users.no_email') }}</div>
                <div v-if="user?.phone" class="text-sm text-gray-500">{{ user.phone }}</div>
              </td>

              <!-- Role -->
              <td class="px-6 py-4 whitespace-nowrap">
                <span
                  :class="getRoleBadgeClass(user?.role)"
                  class="inline-flex px-2 py-1 text-xs font-semibold rounded-full"
                >
                  {{ getRoleDisplayName(user?.role) }}
                </span>
              </td>

              <!-- School -->
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                {{ user?.school?.name || $t('users.not_assigned') }}
              </td>

              <!-- Status -->
              <td class="px-6 py-4 whitespace-nowrap">
                <span
                  :class="getStatusBadgeClass(user)"
                  class="inline-flex px-2 py-1 text-xs font-semibold rounded-full"
                >
                  {{ getUserStatus(user) }}
                </span>
              </td>

              <!-- Joined Date -->
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                {{ formatDate(user?.created_at) }}
              </td>

                     <!-- Actions -->
                     <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                       <div class="flex items-center gap-1">
                         <button
                           type="button"
                           @click="viewUser(user)"
                           class="inline-flex h-11 w-11 items-center justify-center text-primary-600 hover:text-primary-900 rounded-lg hover:bg-primary-50 transition-colors"
                           :aria-label="$t('users.view_user')"
                           :title="$t('users.view_user')"
                         >
                           <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                             <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                             <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                           </svg>
                         </button>
                         <button
                           type="button"
                           @click="editUser(user)"
                           class="inline-flex h-11 w-11 items-center justify-center text-blue-600 hover:text-blue-900 rounded-lg hover:bg-blue-50 transition-colors"
                           :aria-label="$t('users.edit_user')"
                           :title="$t('users.edit_user')"
                         >
                           <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                             <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                           </svg>
                         </button>
                         
                         <!-- Verify/Unverify Button -->
                         <button
                           v-if="!user?.email_verified_at"
                           type="button"
                           @click="verifyUser(user)"
                           class="inline-flex h-11 w-11 items-center justify-center text-green-600 hover:text-green-900 rounded-lg hover:bg-green-50 transition-colors"
                           :aria-label="$t('users.verify_user')"
                           :title="$t('users.verify_user')"
                         >
                           <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                             <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                           </svg>
                         </button>
                         <button
                           v-else
                           type="button"
                           @click="unverifyUser(user)"
                           class="inline-flex h-11 w-11 items-center justify-center text-yellow-600 hover:text-yellow-900 rounded-lg hover:bg-yellow-50 transition-colors"
                           :aria-label="$t('users.unverify_user')"
                           :title="$t('users.unverify_user')"
                         >
                           <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                             <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                           </svg>
                         </button>
                         
                         <button
                           type="button"
                           @click="notifyUser(user)"
                           class="inline-flex h-11 w-11 items-center justify-center text-indigo-600 hover:text-indigo-900 rounded-lg hover:bg-indigo-50 transition-colors"
                           :aria-label="$t('users.notify_user')"
                           :title="$t('users.notify_user')"
                         >
                           <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                             <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5zM4 19h6v-6H4v6zM4 5h6V1H4v4zM4 12h6V6H4v6z"></path>
                           </svg>
                         </button>
                         
                         <button
                           type="button"
                           @click="deleteUser(user)"
                           class="inline-flex h-11 w-11 items-center justify-center text-red-600 hover:text-red-900 rounded-lg hover:bg-red-50 transition-colors"
                           :aria-label="$t('users.delete_user')"
                           :title="$t('users.delete_user')"
                         >
                           <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                             <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                           </svg>
                         </button>
                       </div>
                     </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-if="lastPage > 1" class="flex items-center justify-between px-6 py-4 border-t border-gray-200">
        <button
          type="button"
          class="px-3 py-2 text-sm border rounded-lg disabled:opacity-50"
          :disabled="currentPage <= 1 || loading"
          @click="currentPage -= 1"
        >
          {{ $t('common.previous') }}
        </button>
        <span class="text-sm text-gray-500">{{ currentPage }} / {{ lastPage }}</span>
        <button
          type="button"
          class="px-3 py-2 text-sm border rounded-lg disabled:opacity-50"
          :disabled="currentPage >= lastPage || loading"
          @click="currentPage += 1"
        >
          {{ $t('common.next') }}
        </button>
      </div>
    </div>

    <Teleport to="body">
    <!-- Create/Edit User Modal -->
    <div v-if="showCreateModal || showEditModal" class="fixed inset-0 bg-black bg-opacity-50 overflow-y-auto h-full w-full z-50 flex items-center justify-center p-4">
      <div class="admin-dialog-panel relative bg-white rounded-xl shadow-2xl w-full max-w-2xl shrink-0 max-h-[90vh] overflow-y-auto">
        <!-- Modal Header -->
        <div class="sticky top-0 bg-white border-b border-gray-200 px-6 py-4 rounded-t-xl">
          <div class="flex items-center justify-between">
            <div>
              <h3 class="text-xl font-semibold text-gray-900">
                {{ showEditModal ? $t('users.edit_user_title') : $t('users.create_new_user') }}
              </h3>
              <p class="text-sm text-gray-500 mt-1">
                {{ showEditModal ? $t('users.edit_user_description') : $t('users.create_user_description') }}
              </p>
            </div>
            <button
              @click="closeModal"
              class="p-2 text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded-lg transition-colors"
            >
              <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
              </svg>
            </button>
          </div>
        </div>

        <!-- Modal Body -->
        <div class="p-6">
          <form @submit.prevent="showEditModal ? updateUser() : createUser()" class="space-y-6">
            <!-- Basic Information Section -->
            <div class="space-y-4">
              <div class="border-b border-gray-200 pb-4">
                <h4 class="text-lg font-medium text-gray-900 flex items-center">
                  <svg class="h-5 w-5 text-primary-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                  </svg>
                  {{ $t('users.basic_information') }}
                </h4>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Name -->
                <div>
                  <label for="user-form-name" class="block text-sm font-medium text-gray-700 mb-2">
                    {{ $t('common.name') }} <span class="text-red-500">*</span>
                  </label>
                  <input
                    id="user-form-name"
                    v-model="userForm.name"
                    type="text"
                    required
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
                    :placeholder="$t('users.name_placeholder')"
                  />
                </div>

                <!-- Email -->
                <div>
                  <label for="user-form-email" class="block text-sm font-medium text-gray-700 mb-2">
                    {{ $t('common.email') }} <span class="text-red-500">*</span>
                  </label>
                  <input
                    id="user-form-email"
                    v-model="userForm.email"
                    type="email"
                    required
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
                    :placeholder="$t('users.email_placeholder')"
                  />
                </div>

                <!-- Phone -->
                <div>
                  <label for="user-form-phone" class="block text-sm font-medium text-gray-700 mb-2">
                    {{ $t('users.phone') }}
                  </label>
                  <input
                    id="user-form-phone"
                    v-model="userForm.phone"
                    type="tel"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
                    :placeholder="$t('users.phone_placeholder')"
                  />
                </div>

                <!-- Role -->
                <div>
                  <label for="user-form-role" class="block text-sm font-medium text-gray-700 mb-2">
                    {{ $t('common.role') }} <span class="text-red-500">*</span>
                  </label>
                  <select
                    id="user-form-role"
                    v-model="userForm.role"
                    required
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
                  >
                    <option value="">{{ $t('users.select_role') }}</option>
                    <option v-for="role in assignableRoles" :key="role" :value="role">
                      {{ getRoleDisplayName(role) }}
                    </option>
                  </select>
                </div>
              </div>
            </div>

            <!-- Password Section -->
            <div v-if="!showEditModal" class="space-y-4">
              <div class="border-b border-gray-200 pb-4">
                <h4 class="text-lg font-medium text-gray-900 flex items-center">
                  <svg class="h-5 w-5 text-primary-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                  </svg>
                  {{ $t('users.security') }}
                </h4>
              </div>

              <div>
                <label for="user-form-password" class="block text-sm font-medium text-gray-700 mb-2">
                  {{ $t('common.password') }} <span class="text-red-500">*</span>
                </label>
                <input
                  id="user-form-password"
                  v-model="userForm.password"
                  type="password"
                  required
                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
                  :placeholder="$t('users.password_placeholder')"
                />
              </div>
            </div>

            <!-- Modal Footer -->
            <div class="flex justify-end gap-3 pt-6 border-t border-gray-200">
              <button
                type="button"
                @click="closeModal"
                class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition-colors font-medium"
              >
                {{ $t('common.cancel') }}
              </button>
              <button
                type="submit"
                :disabled="submitting"
                class="px-6 py-3 bg-primary-600 text-white rounded-lg hover:bg-primary-700 focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition-colors font-medium flex items-center"
              >
                <svg v-if="submitting" class="animate-spin -ml-1 mr-3 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                {{ submitting ? $t('common.saving') : (showEditModal ? $t('common.update') : $t('common.create')) }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

     <!-- Bulk Notification Modal -->
     <div v-if="showBulkNotifyModal" class="fixed inset-0 bg-black bg-opacity-50 overflow-y-auto h-full w-full z-50 flex items-center justify-center p-4">
       <div class="relative bg-white rounded-xl shadow-2xl w-full max-w-md">
         <div class="px-6 py-4 border-b border-gray-200">
           <h3 class="text-lg font-semibold text-gray-900">{{ $t('users.notify_selected_users') }}</h3>
           <p class="text-sm text-gray-500 mt-1">{{ $t('users.notify_selected_description', { count: selectedUsers.length }) }}</p>
         </div>
         
         <form @submit.prevent="sendBulkNotification" class="p-6 space-y-4">
           <div>
             <label class="block text-sm font-medium text-gray-700 mb-2">{{ $t('users.subject') }}</label>
             <input
               v-model="bulkNotificationForm.subject"
               type="text"
               required
               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
               :placeholder="$t('users.subject_placeholder')"
             />
           </div>
           
           <div>
             <label class="block text-sm font-medium text-gray-700 mb-2">{{ $t('users.message') }}</label>
             <textarea
               v-model="bulkNotificationForm.message"
               required
               rows="4"
               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
               :placeholder="$t('users.message_placeholder')"
             ></textarea>
           </div>
           
           <div>
             <label class="block text-sm font-medium text-gray-700 mb-2">{{ $t('users.notification_type') }}</label>
             <select
               v-model="bulkNotificationForm.type"
               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
             >
               <option value="email">{{ $t('users.email_only') }}</option>
               <option value="notification">{{ $t('users.notification_only') }}</option>
               <option value="both">{{ $t('users.both_email_notification') }}</option>
             </select>
           </div>
           
           <div class="flex justify-end gap-3 pt-4">
             <button
               type="button"
               @click="showBulkNotifyModal = false"
               class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50"
             >
               {{ $t('common.cancel') }}
             </button>
             <button
               type="submit"
               :disabled="submitting"
               class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 disabled:opacity-50"
             >
               {{ submitting ? $t('common.sending') : $t('users.send_notification') }}
             </button>
           </div>
         </form>
       </div>
     </div>

     <!-- Import Users Modal -->
     <div v-if="showImportModal" class="fixed inset-0 bg-black bg-opacity-50 overflow-y-auto h-full w-full z-50 flex items-center justify-center p-4">
       <div class="relative bg-white rounded-xl shadow-2xl w-full max-w-md">
         <div class="px-6 py-4 border-b border-gray-200">
           <h3 class="text-lg font-semibold text-gray-900">{{ $t('users.import_users') }}</h3>
           <p class="text-sm text-gray-500 mt-1">{{ $t('users.import_users_description') }}</p>
         </div>
         
         <form @submit.prevent="importUsers" class="p-6 space-y-4">
           <div>
             <label class="block text-sm font-medium text-gray-700 mb-2">{{ $t('users.select_file') }}</label>
             <input
               ref="fileInput"
               type="file"
               accept=".csv,.xlsx,.xls"
               required
               @change="handleFileSelect"
               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
             />
             <p class="text-xs text-gray-500 mt-1">{{ $t('users.supported_formats') }}: CSV, XLSX, XLS</p>
           </div>
           
           <div class="flex items-center">
             <input
               v-model="importOptions.updateExisting"
               type="checkbox"
               class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
             />
             <label class="ml-2 text-sm text-gray-700">{{ $t('users.update_existing_users') }}</label>
           </div>
           
           <div class="flex justify-end gap-3 pt-4">
             <button
               type="button"
               @click="showImportModal = false"
               class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50"
             >
               {{ $t('common.cancel') }}
             </button>
             <button
               type="submit"
               :disabled="submitting || !selectedFile"
               class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 disabled:opacity-50"
             >
               {{ submitting ? $t('common.importing') : $t('users.import_users') }}
             </button>
           </div>
         </form>
       </div>
     </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useLanguage } from '@/composables/useLanguage'
import { optimizedApiService } from '@/services/optimizedApi'
import { usersAPI } from '@/services/api'
import { useToast } from '@/composables/useToast'
import { ASSIGNABLE_ROLES } from '@/constants/roles'
import EmptyState from '@/components/EmptyState.vue'
import Swal from 'sweetalert2'

const { t, locale } = useI18n()
const { isRTL } = useLanguage()

const { showToast } = useToast()

// Reactive data
const users = ref<any[]>([])
const loading = ref(false)
const submitting = ref(false)
const searchQuery = ref('')
const roleFilter = ref('')
const statusFilter = ref('')
const currentPage = ref(1)
const lastPage = ref(1)
const totalUsers = ref(0)
const assignableRoles = ASSIGNABLE_ROLES
let searchTimer: ReturnType<typeof setTimeout> | null = null
const showCreateModal = ref(false)
const showEditModal = ref(false)
const editingUser = ref<any>(null)

// Bulk actions
const selectedUsers = ref<number[]>([])
const showBulkActions = ref(false)
const showBulkNotifyModal = ref(false)
const bulkNotificationForm = ref({
  subject: '',
  message: '',
  type: 'email'
})

// Export/Import
const showExportImport = ref(false)
const showImportModal = ref(false)
const selectedFile = ref<File | null>(null)
const importOptions = ref({
  updateExisting: false
})

// Form data
const userForm = ref({
  name: '',
  email: '',
  role: '',
  password: '',
  phone: ''
})

const filteredUsers = computed(() =>
  (users.value || []).filter((user) => user !== null && user !== undefined)
)

const hasActiveFilters = computed(
  () => Boolean(searchQuery.value.trim() || roleFilter.value || statusFilter.value)
)

// Methods
const getRoleDisplayName = (role: string) => {
  const roleMap: { [key: string]: string } = {
    'platform_admin': t('users.platform_admin'),
    'school_admin': t('users.school_admin'),
    'admin': t('users.admin'),
    'instructor': t('users.instructor'),
    'school_teacher': t('users.school_teacher'),
    'teacher': t('users.platform_teacher'),
    'school_student': t('users.school_student'),
    'student': t('users.platform_student'),
    'parent': t('users.parent'),
    'content_moderator': t('users.content_moderator'),
    'support_staff': t('users.support_staff')
  }
  return roleMap[role] || role || t('users.no_role')
}

const getRoleBadgeClass = (role: string) => {
  const roleClasses: { [key: string]: string } = {
    'platform_admin': 'bg-red-100 text-red-800',
    'school_admin': 'bg-red-100 text-red-800',
    'admin': 'bg-red-100 text-red-800',
    'instructor': 'bg-blue-100 text-blue-800',
    'school_teacher': 'bg-blue-100 text-blue-800',
    'teacher': 'bg-blue-100 text-blue-800',
    'school_student': 'bg-green-100 text-green-800',
    'student': 'bg-green-100 text-green-800',
    'parent': 'bg-purple-100 text-purple-800',
    'content_moderator': 'bg-orange-100 text-orange-800',
    'support_staff': 'bg-gray-100 text-gray-800'
  }
  return roleClasses[role] || 'bg-gray-100 text-gray-800'
}

const getStatusBadgeClass = (user: any) => {
  if (user?.email_verified_at) {
    return 'bg-green-100 text-green-800'
  }
  return 'bg-yellow-100 text-yellow-800'
}

const getUserStatus = (user: any) => {
  if (user?.email_verified_at) {
    return t('users.verified')
  }
  return t('users.pending_verification')
}

const formatDate = (dateString: string) => {
  if (!dateString) return t('users.no_date')
  const date = new Date(dateString)
  const dateLocale = locale.value === 'ar' ? 'ar-EG' : 'en-GB'
  return date.toLocaleDateString(dateLocale, { day: 'numeric', month: 'long', year: 'numeric' })
}

const openCreateModal = () => {
  showCreateModal.value = true
}

const clearFilters = () => {
  searchQuery.value = ''
  roleFilter.value = ''
  statusFilter.value = ''
  currentPage.value = 1
}

const loadUsers = async () => {
  loading.value = true
  try {
    const response = await usersAPI.getAll({
      search: searchQuery.value || undefined,
      role: roleFilter.value || undefined,
      status: statusFilter.value || undefined,
      page: currentPage.value,
    })
    const payload = response.data?.data
    const list = payload?.data || payload || []
    users.value = Array.isArray(list) ? list.filter((user: any) => user !== null && user !== undefined) : []
    totalUsers.value = payload?.total ?? users.value.length
    lastPage.value = payload?.last_page ?? 1
  } catch (error: any) {
    showToast(t('users.error_loading_users') + ': ' + (error.response?.data?.message || error.message), 'error')
    users.value = []
    totalUsers.value = 0
    lastPage.value = 1
  } finally {
    loading.value = false
  }
}

const debounceSearch = () => {
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(() => {
    if (currentPage.value !== 1) {
      currentPage.value = 1
      return
    }
    loadUsers()
  }, 300)
}

watch([roleFilter, statusFilter], () => {
  if (currentPage.value === 1) {
    loadUsers()
  } else {
    currentPage.value = 1
  }
})

watch(currentPage, () => {
  loadUsers()
})

const createUser = async () => {
  submitting.value = true
  try {
    await optimizedApiService.users.create(userForm.value)
    showToast(t('users.user_created'), 'success')
    closeModal()
    loadUsers()
  } catch (error: any) {
    showToast(error.response?.data?.message || t('users.error_loading_users'), 'error')
  } finally {
    submitting.value = false
  }
}

const viewUser = (user: any) => {
  // TODO: Implement user view modal or navigate to user details page
}

const editUser = (user: any) => {
  editingUser.value = user
  userForm.value = {
    name: user.name,
    email: user.email,
    role: user.role,
    password: '',
    phone: user.phone || ''
  }
  showEditModal.value = true
}

const updateUser = async () => {
  submitting.value = true
  try {
    const updateData = { ...userForm.value }
    if (updateData.password === '') {
      delete (updateData as any).password // Don't send password if not changed
    }
    
    if (editingUser.value) {
      await optimizedApiService.users.update(editingUser.value.id, updateData)
      showToast(t('users.user_updated'), 'success')
      closeModal()
      loadUsers()
    }
  } catch (error: any) {
    showToast(error.response?.data?.message || t('users.error_loading_users'), 'error')
  } finally {
    submitting.value = false
  }
}

const deleteUser = async (user: any) => {
  const result = await Swal.fire({
    title: t('users.delete_user_confirm'),
    text: t('users.delete_user_warning'),
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#dc2626',
    cancelButtonColor: '#6b7280',
    confirmButtonText: t('common.yes_delete'),
    cancelButtonText: t('common.cancel'),
    background: '#ffffff',
    customClass: {
      confirmButton: 'swal-confirm-delete',
      cancelButton: 'swal-cancel'
    }
  })
  
  if (!result.isConfirmed) return
  
  try {
    await optimizedApiService.users.delete(user.id)
    showToast(t('users.user_deleted'), 'success')
    loadUsers()
  } catch (error: any) {
    showToast(error.response?.data?.message || t('users.error_loading_users'), 'error')
  }
}

const closeModal = () => {
  showCreateModal.value = false
  showEditModal.value = false
  editingUser.value = null
  userForm.value = {
    name: '',
    email: '',
    role: '',
    password: '',
    phone: ''
  }
}

// Selection methods
const toggleSelectAll = () => {
  if (selectedUsers.value.length === filteredUsers.value.length) {
    selectedUsers.value = []
  } else {
    selectedUsers.value = filteredUsers.value.map(user => user.id)
  }
}

const clearSelection = () => {
  selectedUsers.value = []
}

// User verification methods
const verifyUser = async (user: any) => {
  try {
    await usersAPI.verify(user.id)
    showToast(t('users.user_verified'), 'success')
    loadUsers()
  } catch (error: any) {
    showToast(error.response?.data?.message || t('users.error_verifying_user'), 'error')
  }
}

const unverifyUser = async (user: any) => {
  try {
    await usersAPI.unverify(user.id)
    showToast(t('users.user_unverified'), 'success')
    loadUsers()
  } catch (error: any) {
    showToast(error.response?.data?.message || t('users.error_unverifying_user'), 'error')
  }
}

// Notification methods
const notifyUser = async (user: any) => {
  const { value: subject } = await Swal.fire({
    title: t('users.enter_subject'),
    input: 'text',
    inputPlaceholder: t('users.subject_placeholder'),
    showCancelButton: true,
    confirmButtonText: t('common.next'),
    cancelButtonText: t('common.cancel'),
    confirmButtonColor: '#4f46e5',
    cancelButtonColor: '#6b7280',
    background: '#ffffff',
    customClass: {
      confirmButton: 'swal-confirm-primary',
      cancelButton: 'swal-cancel'
    },
    inputValidator: (value) => {
      if (!value) {
        return t('users.subject_required')
      }
    }
  })
  
  if (!subject) return
  
  const { value: message } = await Swal.fire({
    title: t('users.enter_message'),
    input: 'textarea',
    inputPlaceholder: t('users.message_placeholder'),
    showCancelButton: true,
    confirmButtonText: t('users.send_notification'),
    cancelButtonText: t('common.cancel'),
    confirmButtonColor: '#4f46e5',
    cancelButtonColor: '#6b7280',
    background: '#ffffff',
    customClass: {
      confirmButton: 'swal-confirm-primary',
      cancelButton: 'swal-cancel'
    },
    inputValidator: (value) => {
      if (!value) {
        return t('users.message_required')
      }
    }
  })
  
  if (!message) return
  
  try {
    await usersAPI.notify(user.id, {
      subject,
      message,
      type: 'email'
    })
    showToast(t('users.notification_sent'), 'success')
  } catch (error: any) {
    showToast(error.response?.data?.message || t('users.error_sending_notification'), 'error')
  }
}

// Bulk action methods
const bulkVerify = async () => {
  const result = await Swal.fire({
    title: t('users.verify_selected_confirm', { count: selectedUsers.value.length }),
    text: t('users.verify_selected_warning'),
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: '#10b981',
    cancelButtonColor: '#6b7280',
    confirmButtonText: t('users.verify_selected'),
    cancelButtonText: t('common.cancel'),
    background: '#ffffff',
    customClass: {
      confirmButton: 'swal-confirm-success',
      cancelButton: 'swal-cancel'
    }
  })
  
  if (!result.isConfirmed) return
  
  try {
    await usersAPI.bulkOperations({
      action: 'verify',
      user_ids: selectedUsers.value
    })
    showToast(t('users.bulk_verify_success', { count: selectedUsers.value.length }), 'success')
    clearSelection()
    loadUsers()
  } catch (error: any) {
    showToast(error.response?.data?.message || t('users.error_bulk_verify'), 'error')
  }
}

const bulkUnverify = async () => {
  const result = await Swal.fire({
    title: t('users.unverify_selected_confirm', { count: selectedUsers.value.length }),
    text: t('users.unverify_selected_warning'),
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#f59e0b',
    cancelButtonColor: '#6b7280',
    confirmButtonText: t('users.unverify_selected'),
    cancelButtonText: t('common.cancel'),
    background: '#ffffff',
    customClass: {
      confirmButton: 'swal-confirm-warning',
      cancelButton: 'swal-cancel'
    }
  })
  
  if (!result.isConfirmed) return
  
  try {
    await usersAPI.bulkOperations({
      action: 'unverify',
      user_ids: selectedUsers.value
    })
    showToast(t('users.bulk_unverify_success', { count: selectedUsers.value.length }), 'success')
    clearSelection()
    loadUsers()
  } catch (error: any) {
    showToast(error.response?.data?.message || t('users.error_bulk_unverify'), 'error')
  }
}

const bulkDelete = async () => {
  const result = await Swal.fire({
    title: t('users.delete_selected_confirm', { count: selectedUsers.value.length }),
    text: t('users.delete_selected_warning'),
    icon: 'error',
    showCancelButton: true,
    confirmButtonColor: '#dc2626',
    cancelButtonColor: '#6b7280',
    confirmButtonText: t('common.yes_delete'),
    cancelButtonText: t('common.cancel'),
    background: '#ffffff',
    customClass: {
      confirmButton: 'swal-confirm-delete',
      cancelButton: 'swal-cancel'
    }
  })
  
  if (!result.isConfirmed) return
  
  try {
    await usersAPI.bulkOperations({
      action: 'delete',
      user_ids: selectedUsers.value
    })
    showToast(t('users.bulk_delete_success', { count: selectedUsers.value.length }), 'success')
    clearSelection()
    loadUsers()
  } catch (error: any) {
    showToast(error.response?.data?.message || t('users.error_bulk_delete'), 'error')
  }
}

const openBulkNotifyModal = () => {
  showBulkNotifyModal.value = true
  bulkNotificationForm.value = {
    subject: '',
    message: '',
    type: 'email'
  }
}

const sendBulkNotification = async () => {
  submitting.value = true
  try {
    await usersAPI.bulkOperations({
      action: 'notify',
      user_ids: selectedUsers.value,
      subject: bulkNotificationForm.value.subject,
      message: bulkNotificationForm.value.message,
      notification_type: bulkNotificationForm.value.type
    })
    showToast(t('users.bulk_notify_success', { count: selectedUsers.value.length }), 'success')
    showBulkNotifyModal.value = false
    clearSelection()
  } catch (error: any) {
    showToast(error.response?.data?.message || t('users.error_bulk_notify'), 'error')
  } finally {
    submitting.value = false
  }
}

// Export/Import methods
const exportUsers = async () => {
  try {
    const response = await usersAPI.export({
      format: 'csv',
      filters: {
        role: roleFilter.value || undefined,
        status: statusFilter.value || undefined
      }
    })
    
    // Create download link
    const blob = new Blob([response.data], { type: 'text/csv' })
    const url = window.URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.download = `users_export_${new Date().toISOString().split('T')[0]}.csv`
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
    window.URL.revokeObjectURL(url)
    
    showToast(t('users.export_success'), 'success')
  } catch (error: any) {
    showToast(error.response?.data?.message || t('users.error_exporting'), 'error')
  }
}

const openImportModal = () => {
  showImportModal.value = true
  selectedFile.value = null
  importOptions.value = {
    updateExisting: false
  }
}

const handleFileSelect = (event: Event) => {
  const target = event.target as HTMLInputElement
  if (target.files && target.files[0]) {
    selectedFile.value = target.files[0]
  }
}

const importUsers = async () => {
  if (!selectedFile.value) return
  
  submitting.value = true
  try {
    const formData = new FormData()
    formData.append('file', selectedFile.value)
    formData.append('update_existing', importOptions.value.updateExisting.toString())
    
    const response = await usersAPI.import(formData)
    showToast(t('users.import_success', { 
      imported: response.data.imported_count,
      updated: response.data.updated_count,
      errors: response.data.errors.length
    }), 'success')
    
    showImportModal.value = false
    loadUsers()
    
    // Show errors if any
    if (response.data.errors.length > 0) {
      showToast(t('users.import_errors', { count: response.data.errors.length }), 'warning')
    }
  } catch (error: any) {
    showToast(error.response?.data?.message || t('users.error_importing'), 'error')
  } finally {
    submitting.value = false
  }
}

// Click outside handler
const handleClickOutside = (event: Event) => {
  const target = event.target as HTMLElement
  if (!target.closest('.bulk-actions-dropdown')) {
    showBulkActions.value = false
  }
  if (!target.closest('.export-import-dropdown')) {
    showExportImport.value = false
  }
}

// Lifecycle
onMounted(() => {
  loadUsers()
  document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
})
</script>

<style scoped>
/* SweetAlert2 Custom Button Styling */
:deep(.swal-confirm-primary) {
  background-color: #4f46e5 !important;
  border-color: #4f46e5 !important;
  color: white !important;
  font-weight: 500 !important;
  padding: 0.75rem 1.5rem !important;
  border-radius: 0.5rem !important;
  transition: all 0.2s ease-in-out !important;
}

:deep(.swal-confirm-primary:hover) {
  background-color: #4338ca !important;
  border-color: #4338ca !important;
  transform: translateY(-1px) !important;
  box-shadow: 0 4px 12px rgba(79, 70, 229, 0.4) !important;
}

:deep(.swal-confirm-success) {
  background-color: #10b981 !important;
  border-color: #10b981 !important;
  color: white !important;
  font-weight: 500 !important;
  padding: 0.75rem 1.5rem !important;
  border-radius: 0.5rem !important;
  transition: all 0.2s ease-in-out !important;
}

:deep(.swal-confirm-success:hover) {
  background-color: #059669 !important;
  border-color: #059669 !important;
  transform: translateY(-1px) !important;
  box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4) !important;
}

:deep(.swal-confirm-warning) {
  background-color: #f59e0b !important;
  border-color: #f59e0b !important;
  color: white !important;
  font-weight: 500 !important;
  padding: 0.75rem 1.5rem !important;
  border-radius: 0.5rem !important;
  transition: all 0.2s ease-in-out !important;
}

:deep(.swal-confirm-warning:hover) {
  background-color: #d97706 !important;
  border-color: #d97706 !important;
  transform: translateY(-1px) !important;
  box-shadow: 0 4px 12px rgba(245, 158, 11, 0.4) !important;
}

:deep(.swal-confirm-delete) {
  background-color: #dc2626 !important;
  border-color: #dc2626 !important;
  color: white !important;
  font-weight: 500 !important;
  padding: 0.75rem 1.5rem !important;
  border-radius: 0.5rem !important;
  transition: all 0.2s ease-in-out !important;
}

:deep(.swal-confirm-delete:hover) {
  background-color: #b91c1c !important;
  border-color: #b91c1c !important;
  transform: translateY(-1px) !important;
  box-shadow: 0 4px 12px rgba(220, 38, 38, 0.4) !important;
}

:deep(.swal-cancel) {
  background-color: #6b7280 !important;
  border-color: #6b7280 !important;
  color: white !important;
  font-weight: 500 !important;
  padding: 0.75rem 1.5rem !important;
  border-radius: 0.5rem !important;
  transition: all 0.2s ease-in-out !important;
}

:deep(.swal-cancel:hover) {
  background-color: #4b5563 !important;
  border-color: #4b5563 !important;
  transform: translateY(-1px) !important;
  box-shadow: 0 4px 12px rgba(107, 114, 128, 0.4) !important;
}

/* SweetAlert2 Modal Styling */
:deep(.swal2-popup) {
  border-radius: 1rem !important;
  box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25) !important;
  border: 1px solid #e5e7eb !important;
}

:deep(.swal2-title) {
  color: #111827 !important;
  font-weight: 600 !important;
  font-size: 1.25rem !important;
}

:deep(.swal2-content) {
  color: #6b7280 !important;
  font-size: 0.875rem !important;
}

:deep(.swal2-input) {
  border: 1px solid #d1d5db !important;
  border-radius: 0.5rem !important;
  padding: 0.75rem !important;
  font-size: 0.875rem !important;
  transition: border-color 0.2s ease-in-out !important;
}

:deep(.swal2-input:focus) {
  border-color: #4f46e5 !important;
  box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1) !important;
}

:deep(.swal2-textarea) {
  border: 1px solid #d1d5db !important;
  border-radius: 0.5rem !important;
  padding: 0.75rem !important;
  font-size: 0.875rem !important;
  resize: vertical !important;
  min-height: 100px !important;
  transition: border-color 0.2s ease-in-out !important;
}

:deep(.swal2-textarea:focus) {
  border-color: #4f46e5 !important;
  box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1) !important;
}

/* RTL Support for Select Elements */
:deep(.rtl) select,
:deep([dir="rtl"]) select {
  background-position: left 0.75rem center !important;
  padding-left: 2.5rem !important;
  padding-right: 0.75rem !important;
}

:deep(.rtl) select:focus,
:deep([dir="rtl"]) select:focus {
  background-position: left 0.75rem center !important;
}

/* LTR Support for Select Elements */
:deep(.ltr) select,
:deep([dir="ltr"]) select {
  background-position: right 0.75rem center !important;
  padding-right: 2.5rem !important;
  padding-left: 0.75rem !important;
}

:deep(.ltr) select:focus,
:deep([dir="ltr"]) select:focus {
  background-position: right 0.75rem center !important;
}

/* Default select styling with proper background */
select {
  background-image: url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3E%3Cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3E%3C/svg%3E");
  background-position: right 0.75rem center;
  background-repeat: no-repeat;
  background-size: 1.5em 1.5em;
  padding-right: 2.5rem;
  appearance: none;
}

/* RTL select styling */
[dir="rtl"] select,
.rtl select {
  background-position: left 0.75rem center !important;
  padding-left: 2.5rem !important;
  padding-right: 0.75rem !important;
}
</style> 