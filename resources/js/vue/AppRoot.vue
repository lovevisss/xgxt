<script setup>
import WorkspaceNavigation from './components/WorkspaceNavigation.vue';
import { computed, provide } from 'vue';
import WelcomePage from './pages/WelcomePage.vue';
import StudentsPage from './pages/StudentsPage.vue';
import StudentFamiliesPage from './pages/StudentFamiliesPage.vue';
import StudentDataImportPage from './pages/StudentDataImportPage.vue';
import StudentProfilePage from './pages/StudentProfilePage.vue';
import StudentDormitoryPage from './pages/StudentDormitoryPage.vue';
import CounselorAssignmentsPage from './pages/CounselorAssignmentsPage.vue';
import CounselorPermissionsPage from './pages/CounselorPermissionsPage.vue';
import AdminLoginLogsPage from './pages/AdminLoginLogsPage.vue';
import AdminUsersPage from './pages/AdminUsersPage.vue';
import StudentAccessPermissionsPage from './pages/StudentAccessPermissionsPage.vue';
import SyncTasksPage from './pages/SyncTasksPage.vue';
import SnippetsIndexPage from './pages/SnippetsIndexPage.vue';
import SnippetsCreatePage from './pages/SnippetsCreatePage.vue';
import SnippetsShowPage from './pages/SnippetsShowPage.vue';

const props = defineProps({
    workspace: { type: Object, default: () => ({}) },
    page: { type: String, default: '' },
    initialProps: { type: Object, default: () => ({}) },
});

provide('workspace', props.workspace);

const pages = {
    welcome: WelcomePage,
    students: StudentsPage,
    studentFamilies: StudentFamiliesPage,
    studentDataImport: StudentDataImportPage,
    studentProfile: StudentProfilePage,
    studentDormitory: StudentDormitoryPage,
    counselorAssignments: CounselorAssignmentsPage,
    counselorPermissions: CounselorPermissionsPage,
    adminLoginLogs: AdminLoginLogsPage,
    adminUsers: AdminUsersPage,
    studentAccessPermissions: StudentAccessPermissionsPage,
    syncTasks: SyncTasksPage,
    snippetsIndex: SnippetsIndexPage,
    snippetsCreate: SnippetsCreatePage,
    snippetsShow: SnippetsShowPage,
};

const currentPage = computed(() => pages[props.page] || null);
</script>

<template>
    <div :class="{ 'workspace-shell': workspace.authenticated && page !== 'studentProfile' }">
        <WorkspaceNavigation v-if="workspace.authenticated && page !== 'studentProfile'" :workspace="workspace" :page="page" />
        <component :is="currentPage" v-if="currentPage" v-bind="initialProps" />
    </div>
    <div v-if="!currentPage" class="mx-auto mt-10 max-w-2xl rounded-lg border border-danger-line bg-danger-surface p-4 text-danger">
        无法识别页面：{{ page }}
    </div>
</template>
