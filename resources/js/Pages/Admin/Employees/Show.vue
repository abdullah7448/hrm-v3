<template>
    <AdminLayout>
        <template #header>
            Employee Digital Profile
        </template>

        <div class="mt-4 max-w-6xl mx-auto">
            
            <!-- 🟢 Top Header Actions (Mobile Friendly) -->
            <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <Link :href="route('employees.index')" class="flex items-center text-gray-500 hover:text-blue-600 transition font-medium text-sm bg-white px-4 py-2 rounded-lg shadow-sm border border-gray-100">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    Back to List
                </Link>
                <div class="flex gap-4">
                    <!-- Edit Button -->
                    <Link :href="route('employees.edit', employee.id)" class="px-3 py-2 bg-amber-50 text-amber-600 hover:bg-amber-500 hover:text-white border border-amber-200 hover:border-amber-500 text-sm font-bold rounded shadow-sm transition-colors flex items-center gap-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                        Edit
                    </Link>
                    <!-- Terminate / Fire Button (Hidden for Admins) -->
                    <button 
                        v-if="!employee.is_admin"
                        @click="confirmTerminate(employee)" 
                        class="px-3 py-2 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white border border-red-200 hover:border-red-600 text-sm font-bold rounded shadow-sm transition-colors flex items-center gap-1"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        Fire
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
                
                <!-- 🟢 Left Sidebar: Fixed Profile Card (With Profile Photo Support) -->
                <div class="lg:col-span-1 space-y-6">
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="p-6 text-center border-b border-gray-100 bg-gradient-to-b from-gray-50 to-white">
                            <!-- 🟢 Profile Photo or Initial Fallback -->
                            <div class="w-24 h-24 mx-auto rounded-full bg-blue-100 text-blue-600 flex items-center justify-center font-black text-4xl border-4 border-white shadow-md mb-4 uppercase overflow-hidden">
                                <img 
                                    v-if="employee.photo" 
                                    :src="`/storage/${employee.photo}`" 
                                    :alt="employee.name" 
                                    class="w-full h-full object-cover"
                                />
                                <span v-else>{{ employee.name.charAt(0) }}</span>
                            </div>
                            <h2 class="text-xl font-extrabold text-gray-900">{{ employee.name }}</h2>
                            <p class="text-blue-600 font-bold text-sm mt-1">
                                {{ employee.designation || candidateData?.position || 'Employee' }}
                            </p>
                            <span class="inline-block mt-3 px-4 py-1.5 bg-green-100 text-green-700 text-xs font-black uppercase tracking-wider rounded-full shadow-sm">Active Status</span>
                        </div>
                        
                        <!-- Quick Contact Info -->
                        <div class="p-6 space-y-4 bg-white">
                            <div class="flex items-start gap-3">
                                <div class="mt-1 p-2 bg-gray-50 text-gray-400 rounded-lg"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg></div>
                                <div class="overflow-hidden">
                                    <p class="text-xs text-gray-400 font-semibold uppercase tracking-wider">Email</p>
                                    <p class="text-sm font-medium text-gray-800 mt-0.5 truncate">{{ employee.email }}</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <div class="mt-1 p-2 bg-gray-50 text-gray-400 rounded-lg"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg></div>
                                <div>
                                    <p class="text-xs text-gray-400 font-semibold uppercase tracking-wider">Phone</p>
                                    <p class="text-sm font-medium text-gray-800 mt-0.5">{{ employee.phone || candidateData?.phone || 'Not Provided' }}</p>
                                </div>
                            </div>
                            <div v-if="employee.tipsoi_identifier" class="flex items-start gap-3">
                                <div class="mt-1 p-2 bg-indigo-50 text-indigo-500 rounded-lg"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4"></path></svg></div>
                                <div>
                                    <p class="text-xs text-gray-400 font-semibold uppercase tracking-wider">Biometric ID</p>
                                    <p class="text-sm font-mono font-bold text-indigo-700 mt-0.5">{{ employee.tipsoi_identifier }}</p>
                                </div>
                            </div>
                            <div v-if="employee.telegram_id" class="flex items-start gap-3">
                                <div class="mt-1 p-2 bg-sky-50 text-sky-500 rounded-lg"><svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg></div>
                                <div>
                                    <p class="text-xs text-gray-400 font-semibold uppercase tracking-wider">Telegram ID</p>
                                    <p class="text-sm font-mono font-bold text-sky-700 mt-0.5">{{ employee.telegram_id }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Today's Live Attendance Sidebar Card -->
                    <div
                        v-if="todayAttendance"
                        @click="activeTab = 'attendance'"
                        class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 cursor-pointer hover:border-blue-300 transition space-y-3"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold uppercase tracking-wider text-gray-500">Today's Attendance</span>
                            <span class="inline-flex items-center gap-1.5 text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                                LIVE
                            </span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span
                                v-if="todayAttendance.status === 'present'"
                                class="px-3 py-1 bg-emerald-100 text-emerald-700 text-xs font-extrabold rounded-full"
                            >
                                Present
                            </span>
                            <span
                                v-else-if="todayAttendance.status === 'late'"
                                class="px-3 py-1 bg-amber-100 text-amber-700 text-xs font-extrabold rounded-full"
                            >
                                Late
                            </span>
                            <span
                                v-else-if="todayAttendance.status === 'leave'"
                                class="px-3 py-1 bg-sky-100 text-sky-700 text-xs font-extrabold rounded-full"
                            >
                                {{ todayAttendance.leave_type || 'On Leave' }}
                            </span>
                            <span
                                v-else
                                class="px-3 py-1 bg-rose-100 text-rose-700 text-xs font-extrabold rounded-full"
                            >
                                Absent
                            </span>
                            <span v-if="todayAttendance.punch_type" class="text-[11px] font-semibold text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded capitalize">
                                {{ todayAttendance.punch_type }}
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 pt-2 border-t border-gray-100 text-xs">
                            <div class="bg-slate-50 rounded-xl p-2.5">
                                <span class="text-[10px] font-bold uppercase text-gray-400 block">Check In</span>
                                <span class="font-mono font-bold text-emerald-700">{{ formatTime12h(todayAttendance.check_in) }}</span>
                                <span v-if="todayAttendance.late_minutes > 0" class="block text-[10px] font-bold text-amber-700 mt-0.5">
                                    +{{ formatMinutesShort(todayAttendance.late_minutes) }} late
                                </span>
                            </div>
                            <div class="bg-slate-50 rounded-xl p-2.5">
                                <span class="text-[10px] font-bold uppercase text-gray-400 block">Check Out</span>
                                <span class="font-mono font-bold text-slate-700">{{ formatTime12h(todayAttendance.check_out) }}</span>
                                <span v-if="todayAttendance.out_status === 'early_out' && todayAttendance.early_out_minutes > 0" class="block text-[10px] font-bold text-rose-600 mt-0.5">
                                    Early Out (-{{ formatMinutesShort(todayAttendance.early_out_minutes) }})
                                </span>
                                <span v-else-if="todayAttendance.out_status === 'overtime' && todayAttendance.overtime_minutes > 0" class="block text-[10px] font-bold text-indigo-600 mt-0.5">
                                    Overtime (+{{ formatMinutesShort(todayAttendance.overtime_minutes) }})
                                </span>
                            </div>
                        </div>
                        <div v-if="employeeShift" class="text-[11px] text-center font-semibold text-slate-600 bg-slate-50 border border-slate-100 rounded-lg py-1.5 px-2">
                            {{ employeeShift.name }} · <span class="font-mono">{{ formatTime12h(employeeShift.in_time) }} – {{ formatTime12h(employeeShift.out_time) }}</span>
                        </div>
                        <div v-if="todayAttendance.working_minutes" class="text-[11px] text-center font-bold text-indigo-600 bg-indigo-50/70 rounded-lg py-1">
                            Logged: {{ formatDuration(todayAttendance.working_minutes) }}
                        </div>
                    </div>
                </div>

                <!-- 🟢 Right Content: Tabbed Interface -->
                <div class="lg:col-span-3">
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                        
                        <!-- Tabs Navigation (Mobile Scrollable) -->
                        <div class="border-b border-gray-200 bg-gray-50">
                            <nav class="flex overflow-x-auto custom-scrollbar" aria-label="Tabs">
                                <button 
                                    v-for="tab in tabs" 
                                    :key="tab.id"
                                    @click="activeTab = tab.id"
                                    :class="[
                                        activeTab === tab.id 
                                            ? 'border-blue-500 text-blue-600 bg-white' 
                                            : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                                        'whitespace-nowrap py-4 px-6 border-b-2 font-bold text-sm transition-colors flex items-center gap-2 outline-none'
                                    ]"
                                >
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" v-html="tab.icon"></svg>
                                    {{ tab.name }}
                                </button>
                            </nav>
                        </div>

                        <!-- 🟢 TAB 1: Personal Info, IQ Assessment & Salary Setup -->
                        <div v-show="activeTab === 'personal'" class="p-6 md:p-8 animate-fade-in space-y-8">
                            
                            <!-- Personal & Job Information -->
                            <div>
                                <h3 class="text-lg font-bold text-gray-900 mb-4">Personal & Job Information</h3>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                    <div class="p-4 bg-gray-50 rounded-xl border border-gray-100">
                                        <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Full Name</p>
                                        <p class="font-medium text-gray-900">{{ employee.name }}</p>
                                    </div>
                                    <div class="p-4 bg-gray-50 rounded-xl border border-gray-100">
                                        <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Date of Joining</p>
                                        <p class="font-medium text-gray-900">{{ formatDate(employee.joining_date) }}</p>
                                    </div>
                                    <div class="p-4 bg-gray-50 rounded-xl border border-gray-100">
                                        <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Designation / Role</p>
                                        <p class="font-medium text-gray-900">{{ employee.designation || candidateData?.position || 'Employee' }}</p>
                                    </div>
                                    <div class="p-4 bg-gray-50 rounded-xl border border-gray-100">
                                        <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Department</p>
                                        <p class="font-medium text-blue-600 uppercase">{{ employee.department || 'N/A' }}</p>
                                    </div>
                                </div>
                            </div>

                            <!-- 🟢 NEW: IQ Test Assessment Section (Funnel Q&A vs Manual PDF Upload) -->
                            <div class="border-t border-gray-100 pt-6">
                                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 mb-4">
                                    <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                                        <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"></path></svg>
                                        IQ Test Assessment Result
                                    </h3>
                                    <span v-if="hasFunnelIqData" class="px-3 py-1 bg-purple-100 text-purple-700 text-xs font-bold rounded-full">
                                        Synced from Recruitment Funnel
                                    </span>
                                    <span v-else class="px-3 py-1 bg-gray-100 text-gray-700 text-xs font-bold rounded-full">
                                        Manual / Direct Entry Record
                                    </span>
                                </div>

                                <!-- CASE A: ফানেল থেকে আসলে সরাসরি IQ প্রশ্ন ও উত্তর দেখাবে -->
                                <div v-if="hasFunnelIqData" class="space-y-3 max-h-96 overflow-y-auto custom-scrollbar bg-gray-50 p-4 rounded-2xl border border-gray-200">
                                    <div 
                                        v-for="(item, index) in iqAnswersList" 
                                        :key="index" 
                                        class="bg-white p-4 rounded-xl shadow-sm border border-gray-100"
                                    >
                                        <p class="font-bold text-gray-800 text-sm flex gap-2">
                                            <span class="text-purple-600">Q{{ index + 1 }}:</span> 
                                            <span v-html="item.question"></span>
                                        </p>
                                        <p class="text-gray-600 mt-2 text-sm bg-purple-50/60 p-2.5 rounded-lg border border-purple-100">
                                            Ans: <span class="font-bold text-blue-700">{{ item.answer || 'Not answered' }}</span>
                                        </p>
                                    </div>
                                </div>

                                <!-- CASE B: ফানেল থেকে না আসলে (Manual Employee) PDF ভিউ এবং আপলোড করার বক্স দেখাবে -->
                                <div v-else class="bg-gray-50 p-6 rounded-2xl border border-gray-200 space-y-4">
                                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                                        <div class="flex items-center gap-3">
                                            <div class="p-3 bg-white rounded-xl shadow-sm border border-gray-100 text-purple-600">
                                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                                            </div>
                                            <div>
                                                <p class="font-bold text-gray-800 text-sm">IQ Test Result Sheet (PDF)</p>
                                                <p class="text-xs text-gray-500">
                                                    {{ employee.iq_pdf_path ? 'IQ test PDF is uploaded and available to view.' : 'No funnel IQ data found. Upload a PDF result sheet for this employee.' }}
                                                </p>
                                            </div>
                                        </div>

                                        <a 
                                            v-if="employee.iq_pdf_path" 
                                            :href="`/storage/${employee.iq_pdf_path}`" 
                                            target="_blank" 
                                            class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold rounded-xl shadow-sm transition flex items-center gap-1.5"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                            View IQ Result PDF
                                        </a>
                                    </div>

                                    <!-- Upload / Replace IQ PDF Form -->
                                    <form @submit.prevent="submitIqPdf" class="flex flex-col sm:flex-row items-center gap-3 pt-3 border-t border-gray-200">
                                        <input 
                                            type="file" 
                                            accept="application/pdf"
                                            @change="handleIqFileChange"
                                            class="block w-full text-xs text-gray-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-purple-100 file:text-purple-700 hover:file:bg-purple-200 bg-white rounded-xl border border-gray-300 p-1"
                                        />
                                        <button 
                                            type="submit" 
                                            :disabled="iqPdfForm.processing || !iqPdfForm.iq_pdf"
                                            class="w-full sm:w-auto whitespace-nowrap px-5 py-2.5 bg-blue-600 hover:bg-blue-700 disabled:bg-gray-400 text-white font-bold text-xs rounded-xl shadow transition"
                                        >
                                            {{ employee.iq_pdf_path ? 'Replace PDF' : 'Upload IQ PDF' }}
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <!-- 🟢 Admin Salary & Shift Configuration Form -->
                            <div class="border-t border-gray-100 pt-6">
                                <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                                    <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    Salary & Shift Configuration (Admin Only)
                                </h3>
                                
                                <form @submit.prevent="updateEmployeeProfile" class="grid grid-cols-1 sm:grid-cols-2 gap-6 bg-gray-50 p-6 rounded-2xl border border-gray-200">
                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">Basic Salary (BDT)</label>
                                        <input 
                                            type="number" 
                                            v-model="profileForm.basic_salary" 
                                            class="w-full border-gray-300 rounded-xl text-sm focus:ring-blue-500 focus:border-blue-500 shadow-sm"
                                            placeholder="E.g., 25000"
                                        >
                                    </div>
                                    <div>
                                        <div class="flex items-center justify-between mb-2">
                                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider">Assigned Shift</label>
                                            <Link :href="route('shifts.index')" class="text-[11px] font-bold text-indigo-600 hover:underline">Manage Shifts</Link>
                                        </div>
                                        <select
                                            v-if="shifts && shifts.length > 0"
                                            v-model="profileForm.shift_id"
                                            class="w-full border-gray-300 rounded-xl text-sm focus:ring-blue-500 focus:border-blue-500 shadow-sm"
                                        >
                                            <option value="" disabled>-- Select Shift --</option>
                                            <option v-for="shift in shifts" :key="shift.id" :value="shift.id">
                                                {{ shift.name }} ({{ formatTime12h(shift.in_time) }} – {{ formatTime12h(shift.out_time) }})
                                            </option>
                                        </select>
                                        <select
                                            v-else
                                            v-model="profileForm.shift_type"
                                            class="w-full border-gray-300 rounded-xl text-sm focus:ring-blue-500 focus:border-blue-500 shadow-sm"
                                        >
                                            <option value="morning">Morning Shift (9:00 AM)</option>
                                            <option value="evening">Evening Shift (2:00 PM)</option>
                                        </select>
                                    </div>
                                    <div class="sm:col-span-2 flex justify-end">
                                        <button 
                                            type="submit" 
                                            class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm rounded-xl shadow transition"
                                            :disabled="profileForm.processing"
                                        >
                                            Save Changes
                                        </button>
                                    </div>
                                </form>
                            </div>

                        </div>

                        <!-- 🟢 TAB 2: Documents -->
                        <div v-show="activeTab === 'documents'" class="p-6 md:p-8 animate-fade-in">
                            <h3 class="text-lg font-bold text-gray-900 mb-6">Recruitment Documents</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <!-- NID Card -->
                                <div class="border border-gray-200 rounded-xl p-4 bg-gray-50 flex items-start gap-4 hover:shadow-md transition">
                                    <div class="p-3 bg-white rounded-lg shadow-sm border border-gray-100 text-blue-500">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"></path></svg>
                                    </div>
                                    <div>
                                        <p class="font-bold text-gray-800 text-sm">National ID Card</p>
                                        <a v-if="employee.nid_path || candidateData?.nid_path" :href="`/storage/${employee.nid_path || candidateData.nid_path}`" target="_blank" class="text-xs text-white bg-blue-600 hover:bg-blue-700 px-3 py-1.5 rounded font-bold mt-2 inline-block transition">View Document</a>
                                        <p v-else class="text-xs text-red-500 font-bold mt-2 bg-red-50 px-2 py-1 rounded inline-block">Not Uploaded</p>
                                    </div>
                                </div>
                                
                                <!-- Certificate/CV -->
                                <div class="border border-gray-200 rounded-xl p-4 bg-gray-50 flex items-start gap-4 hover:shadow-md transition">
                                    <div class="p-3 bg-white rounded-lg shadow-sm border border-gray-100 text-indigo-500">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                                    </div>
                                    <div>
                                        <p class="font-bold text-gray-800 text-sm">Certificate / CV</p>
                                        <a v-if="employee.certificate_path || candidateData?.certificate_path" :href="`/storage/${employee.certificate_path || candidateData.certificate_path}`" target="_blank" class="text-xs text-white bg-indigo-600 hover:bg-indigo-700 px-3 py-1.5 rounded font-bold mt-2 inline-block transition">View Document</a>
                                        <p v-else class="text-xs text-red-500 font-bold mt-2 bg-red-50 px-2 py-1 rounded inline-block">Not Uploaded</p>
                                    </div>
                                </div>

                                <!-- Resume -->
                                <div class="border border-gray-200 rounded-xl p-4 bg-gray-50 flex items-start gap-4 hover:shadow-md transition">
                                    <div class="p-3 bg-white rounded-lg shadow-sm border border-gray-100 text-green-500">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                    </div>
                                    <div>
                                        <p class="font-bold text-gray-800 text-sm">Resume File</p>
                                        <a v-if="employee.resume_path || candidateData?.resume_path" :href="`/storage/${employee.resume_path || candidateData.resume_path}`" target="_blank" class="text-xs text-white bg-green-600 hover:bg-green-700 px-3 py-1.5 rounded font-bold mt-2 inline-block transition">View Document</a>
                                        <p v-else class="text-xs text-red-500 font-bold mt-2 bg-red-50 px-2 py-1 rounded inline-block">Not Uploaded</p>
                                    </div>
                                </div>

                                <!-- Deed Paper -->
                                <div class="border border-gray-200 rounded-xl p-4 bg-gray-50 flex items-start gap-4 hover:shadow-md transition">
                                    <div class="p-3 bg-white rounded-lg shadow-sm border border-gray-100 text-blue-500">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                    </div>
                                    <div>
                                        <p class="font-bold text-gray-800 text-sm">Deed Paper</p>
                                        <a v-if="employee.deed_paper_path || candidateData?.deed_paper_path" :href="`/storage/${employee.deed_paper_path || candidateData.deed_paper_path}`" target="_blank" class="text-xs text-white bg-blue-600 hover:bg-blue-700 px-3 py-1.5 rounded font-bold mt-2 inline-block transition">View Document</a>
                                        <p v-else class="text-xs text-red-500 font-bold mt-2 bg-red-50 px-2 py-1 rounded inline-block">Not Uploaded</p>
                                    </div>
                                </div>

                                <!-- Portfolio Link -->
                                <div v-if="candidateData?.portfolio" class="border border-gray-200 rounded-xl p-4 bg-gray-50 flex flex-col justify-center hover:shadow-md transition">
                                    <div class="flex items-center gap-2 mb-2">
                                        <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg>
                                        <span class="font-bold text-gray-800 text-sm">Portfolio Link</span>
                                    </div>
                                    <a :href="candidateData.portfolio" target="_blank" class="text-sm text-blue-600 hover:underline truncate">{{ candidateData.portfolio }}</a>
                                </div>
                            </div>
                        </div>

                        <!-- 🟢 TAB 3: Attendance Tracker -->
                        <div v-show="activeTab === 'attendance'" class="animate-fade-in">
                            <div class="p-6 md:p-8">
                                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
                                    <div class="flex items-center gap-3">
                                        <h3 class="text-lg font-bold text-gray-900">Attendance Tracker</h3>
                                        <button
                                            type="button"
                                            @click="isLiveAttendanceSync = !isLiveAttendanceSync"
                                            :class="isLiveAttendanceSync
                                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                : 'bg-gray-100 text-gray-500 border-gray-200'"
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border transition"
                                            title="Auto-updates every 5 seconds when employee punches on biometric machine"
                                        >
                                            <span class="w-2 h-2 rounded-full" :class="isLiveAttendanceSync ? 'bg-emerald-500 animate-ping' : 'bg-gray-400'"></span>
                                            <span>{{ isLiveAttendanceSync ? 'Live Sync ON' : 'Paused' }}</span>
                                        </button>
                                    </div>
                                    
                                    <!-- Filter Tool -->
                                    <div class="flex items-center gap-3 bg-gray-50 p-2 rounded-lg border border-gray-200">
                                        <input 
                                            type="month" 
                                            v-model="selectedMonthYear" 
                                            class="border-none bg-transparent text-sm focus:ring-0 text-gray-700 font-medium"
                                        >
                                        <button 
                                            @click="applyFilter" 
                                            class="px-4 py-1.5 bg-blue-600 text-white text-sm font-bold rounded hover:bg-blue-700 transition shadow-sm"
                                        >
                                            Filter
                                        </button>
                                    </div>
                                </div>

                                <!-- Summary Mini-Cards -->
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
                                    <div class="p-4 bg-green-50 rounded-xl border border-green-100 text-center">
                                        <h4 class="text-2xl font-black text-green-600">{{ attSummary.present }}</h4>
                                        <p class="text-xs font-bold text-green-800 uppercase mt-1">Present</p>
                                    </div>
                                    <div class="p-4 bg-yellow-50 rounded-xl border border-yellow-100 text-center">
                                        <h4 class="text-2xl font-black text-yellow-600">{{ attSummary.late }}</h4>
                                        <p class="text-xs font-bold text-yellow-800 uppercase mt-1">Late</p>
                                    </div>
                                    <div class="p-4 bg-sky-50 rounded-xl border border-sky-100 text-center">
                                        <h4 class="text-2xl font-black text-sky-600">{{ attSummary.leave || 0 }}</h4>
                                        <p class="text-xs font-bold text-sky-800 uppercase mt-1">On Leave</p>
                                    </div>
                                    <div class="p-4 bg-red-50 rounded-xl border border-red-100 text-center">
                                        <h4 class="text-2xl font-black text-red-500">{{ attSummary.absent }}</h4>
                                        <p class="text-xs font-bold text-red-800 uppercase mt-1">Absent</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Attendance Table -->
                            <div class="overflow-x-auto max-h-96 custom-scrollbar border-t border-gray-100">
                                <table class="w-full text-left border-collapse">
                                    <thead class="sticky top-0 bg-gray-50 shadow-sm z-10">
                                        <tr class="border-b border-gray-100 text-gray-500 text-xs uppercase tracking-wider">
                                            <th class="p-4 font-bold">Date</th>
                                            <th class="p-4 font-bold">Check In</th>
                                            <th class="p-4 font-bold">Check Out</th>
                                            <th class="p-4 font-bold">Hours / Mode</th>
                                            <th class="p-4 font-bold text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-50">
                                        <tr v-for="att in attendances" :key="att.date" class="hover:bg-blue-50/50 transition">
                                            <td class="p-4 text-sm font-medium text-gray-900 whitespace-nowrap">{{ att.date }}</td>
                                            <td class="p-4 text-sm text-gray-600 font-mono whitespace-nowrap">
                                                <div>{{ formatTime12h(att.check_in) }}</div>
                                                <span v-if="att.check_in && att.late_minutes > 0" class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-sans text-[10px] font-bold">
                                                    +{{ formatMinutesShort(att.late_minutes) }} late
                                                </span>
                                            </td>
                                            <td class="p-4 text-sm text-gray-600 font-mono whitespace-nowrap">
                                                <div>{{ formatTime12h(att.check_out) }}</div>
                                                <span v-if="att.out_status === 'early_out' && att.early_out_minutes > 0" class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 font-sans text-[10px] font-bold">
                                                    Early Out (-{{ formatMinutesShort(att.early_out_minutes) }})
                                                </span>
                                                <span v-else-if="att.out_status === 'overtime' && att.overtime_minutes > 0" class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-700 font-sans text-[10px] font-bold">
                                                    Overtime (+{{ formatMinutesShort(att.overtime_minutes) }})
                                                </span>
                                            </td>
                                            <td class="p-4 text-xs whitespace-nowrap">
                                                <div class="flex items-center gap-1.5">
                                                    <span v-if="att.working_minutes" class="font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded">
                                                        {{ formatDuration(att.working_minutes) }}
                                                    </span>
                                                    <span v-if="att.punch_type" class="capitalize font-semibold text-slate-600 bg-slate-100 px-2 py-0.5 rounded">
                                                        {{ att.punch_type }}
                                                    </span>
                                                    <span v-if="!att.working_minutes && !att.punch_type" class="text-gray-300">--</span>
                                                </div>
                                            </td>
                                            <td class="p-4 text-center whitespace-nowrap">
                                                <span v-if="att.status === 'present'" class="px-2 py-1 bg-green-100 text-green-700 text-xs font-bold rounded capitalize">Present</span>
                                                <span v-else-if="att.status === 'late'" class="px-2 py-1 bg-yellow-100 text-yellow-700 text-xs font-bold rounded capitalize">
                                                    Late <span v-if="att.is_late_approved" class="text-green-700 font-bold">(Approved)</span>
                                                </span>
                                                <span v-else-if="att.status === 'leave'" class="px-2 py-1 bg-blue-100 text-blue-700 text-xs font-bold rounded capitalize">{{ att.leave_type || 'On Leave' }}</span>
                                                <span v-else class="px-2 py-1 bg-red-100 text-red-700 text-xs font-bold rounded capitalize">Absent</span>
                                            </td>
                                        </tr>
                                        <tr v-if="attendances.length === 0">
                                            <td colspan="5" class="p-12 text-center">
                                                <div class="flex flex-col items-center justify-center">
                                                    <svg class="w-12 h-12 text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                                    <p class="text-gray-500 font-medium">No attendance records found for {{ attSummary.month_name }}.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- 🟢 TAB 4: Payroll & Pay Slip (Dynamic Builder + Variable Trackers) -->
                        <div v-show="activeTab === 'payroll'" class="p-6 md:p-8 animate-fade-in space-y-8">
                            
                            <!-- Top Action & Month Filter Bar -->
                            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 bg-gray-50 p-4 rounded-xl border border-gray-200">
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h3 class="text-lg font-bold text-gray-900">
                                            Payslip Builder — <span class="text-blue-600">{{ payroll?.month_name }}</span>
                                        </h3>
                                        <span v-if="payroll?.is_saved" class="px-2.5 py-0.5 bg-green-100 text-green-700 text-xs font-bold rounded-full">
                                            Saved ({{ payroll.updated_at_formatted }})
                                        </span>
                                        <span v-else class="px-2.5 py-0.5 bg-amber-100 text-amber-700 text-xs font-bold rounded-full">
                                            Not Saved Yet (Auto-Calculated)
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1">Filter by month to view or update any month's variable upsells, fines & advances</p>
                                </div>

                                <div class="flex flex-wrap items-center gap-3 w-full lg:w-auto">
                                    <!-- Month Switcher -->
                                    <div class="flex items-center gap-2 bg-white px-3 py-1.5 rounded-xl border border-gray-300 shadow-sm">
                                        <span class="text-xs font-bold text-gray-500 uppercase">Month:</span>
                                        <input 
                                            type="month" 
                                            v-model="selectedMonthYear" 
                                            @change="applyFilter"
                                            class="border-none bg-transparent text-sm font-bold text-gray-800 focus:ring-0 p-0"
                                        >
                                    </div>

                                    <button 
                                        @click="recalculateFromRules" 
                                        type="button"
                                        class="px-3.5 py-2 bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs rounded-xl shadow transition"
                                    >
                                        Auto Recalculate
                                    </button>

                                    <button 
                                        @click="savePayrollData" 
                                        type="button"
                                        :disabled="payrollForm.processing"
                                        class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm rounded-xl shadow transition"
                                    >
                                        {{ payroll?.is_saved ? 'Update Payslip' : 'Save Payslip' }}
                                    </button>

                                    <button 
                                        @click="printPaySlip" 
                                        type="button"
                                        class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white font-bold text-sm rounded-xl shadow transition flex items-center gap-1.5"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                                        Print
                                    </button>
                                </div>
                            </div>

                            <!-- 🟢 Dynamic Input Editor Panel (Admin Control) -->
                            <div class="bg-gray-50 p-6 rounded-2xl border border-gray-200 space-y-6">
                                
                                <!-- Section 1: Attendance & Training/Intern Split -->
                                <div>
                                    <h4 class="font-bold text-gray-800 text-sm uppercase tracking-wider border-b pb-2 mb-4">1. Attendance & Period Split ({{ payroll?.month_name }})</h4>
                                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-4">
                                        <div>
                                            <label class="block text-xs font-bold text-gray-600 mb-1">Day Count (Month Days)</label>
                                            <input type="number" v-model.number="payrollForm.day_count" @input="recalculateFromRules" class="w-full rounded-lg border-gray-300 text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-blue-700 mb-1">Active Days (Total)</label>
                                            <input type="number" v-model.number="payrollForm.active_days" @input="recalculateFromRules" class="w-full rounded-lg border-blue-300 text-sm font-bold text-blue-700 bg-blue-50">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-purple-700 mb-1">Training Days (3-10)</label>
                                            <input type="number" v-model.number="payrollForm.training_days" @input="recalculateFromRules" class="w-full rounded-lg border-purple-300 text-sm bg-purple-50">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-indigo-700 mb-1">Internship Days</label>
                                            <input type="number" v-model.number="payrollForm.internship_days" @input="recalculateFromRules" class="w-full rounded-lg border-indigo-300 text-sm bg-indigo-50">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-indigo-700 mb-1">Internship Rate (%)</label>
                                            <input type="number" v-model.number="payrollForm.internship_percent" @input="recalculateFromRules" class="w-full rounded-lg border-indigo-300 text-sm bg-indigo-50" placeholder="60 - 80">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-gray-600 mb-1">Leave Days (Allowed: 4)</label>
                                            <input type="number" v-model.number="payrollForm.leave_days" @input="recalculateFromRules" class="w-full rounded-lg border-gray-300 text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-gray-600 mb-1">Leave Days Hold</label>
                                            <input type="number" v-model.number="payrollForm.leave_days_hold" class="w-full rounded-lg border-gray-300 text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-yellow-700 mb-1">Unapproved Late</label>
                                            <input type="number" v-model.number="payrollForm.late_days" @input="recalculateFromRules" class="w-full rounded-lg border-yellow-300 text-sm bg-yellow-50">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-red-600 mb-1">Absent Days</label>
                                            <input type="number" v-model.number="payrollForm.absent_days" class="w-full rounded-lg border-red-300 text-sm bg-red-50">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-gray-600 mb-1">Payment Address</label>
                                            <input type="text" v-model="payrollForm.payment_address" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Cash / Bank / bKash">
                                        </div>
                                    </div>
                                </div>

                                <!-- Section 2: Core Salary & Fixed/Auto Amounts -->
                                <div>
                                    <h4 class="font-bold text-gray-800 text-sm uppercase tracking-wider border-b pb-2 mb-4">2. Salary, Fixed Bonuses & Attendance Fine (BDT)</h4>
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                                        <div>
                                            <div class="flex justify-between items-center mb-1">
                                                <label class="block text-xs font-bold text-gray-700">Basic Salary (Profile)</label>
                                                <button type="button" @click="activeTab = 'personal'" class="text-[10px] text-blue-600 font-bold hover:underline">Edit Profile</button>
                                            </div>
                                            <input type="number" :value="employee.basic_salary || 0" readonly class="w-full rounded-lg border-gray-300 bg-gray-200 text-gray-700 text-sm font-black cursor-not-allowed">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-green-700 mb-1">Received Basic Salary</label>
                                            <input type="number" v-model.number="payrollForm.received_basic_salary" class="w-full rounded-lg border-green-300 text-sm bg-green-50 font-bold">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-purple-700 mb-1">Training Payment (1k)</label>
                                            <input type="number" v-model.number="payrollForm.training_payment" class="w-full rounded-lg border-purple-300 text-sm bg-purple-50 font-bold">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-indigo-700 mb-1">Internship Payment</label>
                                            <input type="number" v-model.number="payrollForm.internship_payment" class="w-full rounded-lg border-indigo-300 text-sm bg-indigo-50 font-bold">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-green-700 mb-1">Attendance Bonus</label>
                                            <input type="number" v-model.number="payrollForm.attendance_bonus" class="w-full rounded-lg border-gray-300 text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-green-700 mb-1">Overtime (Unused Leave)</label>
                                            <input type="number" v-model.number="payrollForm.overtime" class="w-full rounded-lg border-gray-300 text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-green-700 mb-1">Eid Bonus</label>
                                            <input type="number" v-model.number="payrollForm.eid_bonus" class="w-full rounded-lg border-gray-300 text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-green-700 mb-1">Baby Care Bonus</label>
                                            <input type="number" v-model.number="payrollForm.baby_care_bonus" class="w-full rounded-lg border-gray-300 text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-red-600 mb-1">Pre-Payment (-)</label>
                                            <input type="number" v-model.number="payrollForm.pre_payment" class="w-full rounded-lg border-red-300 text-sm bg-red-50">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-red-600 mb-1">Absent / Late Fine (Auto)</label>
                                            <input type="number" v-model.number="payrollForm.absent_fine" class="w-full rounded-lg border-red-300 text-sm bg-red-50 font-bold">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-emerald-700 mb-1">Total Up Sale Bonus (+)</label>
                                            <input type="number" v-model.number="payrollForm.upsale_payment" class="w-full rounded-lg border-emerald-300 text-sm bg-emerald-50 font-bold">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-rose-700 mb-1">Total Normal / Mistake Fine (-)</label>
                                            <input type="number" v-model.number="payrollForm.normal_fine" class="w-full rounded-lg border-rose-300 text-sm bg-rose-50 font-bold">
                                        </div>
                                    </div>
                                </div>

                                <!-- 🟢 Section 3: Variable Trackers (Upsell Bonus, Mistake Fines, Advance Salary) -->
                                <div class="grid grid-cols-1 gap-6 pt-2">
                                    
                                    <!-- 3A. Daily / Variable Up Sale Bonus Tracker -->
                                    <div class="bg-white p-4 rounded-xl border border-emerald-200 space-y-3">
                                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 border-b border-gray-100 pb-2">
                                            <div>
                                                <h5 class="font-bold text-emerald-700 text-sm">3A. Up Sale Payment / Bonus Tracker (Daily or Multiple Entries)</h5>
                                                <p class="text-xs text-gray-500">Add daily upsell commission/bonus throughout the month.</p>
                                            </div>
                                            <div class="text-right">
                                                <span class="text-xs font-bold text-gray-500 uppercase">Total Up Sale: </span>
                                                <span class="text-lg font-black text-emerald-600">Tk {{ payrollForm.upsale_payment }}</span>
                                            </div>
                                        </div>

                                        <div v-if="payrollForm.upsale_logs && payrollForm.upsale_logs.length > 0" class="space-y-1.5 max-h-40 overflow-y-auto pr-1">
                                            <div 
                                                v-for="(item, index) in payrollForm.upsale_logs" 
                                                :key="index"
                                                class="flex justify-between items-center bg-emerald-50/70 px-3 py-2 rounded-lg border border-emerald-100 text-xs"
                                            >
                                                <div class="flex items-center gap-3">
                                                    <span class="px-2 py-0.5 bg-emerald-200 text-emerald-800 font-bold rounded">#{{ index + 1 }}</span>
                                                    <span class="font-bold text-gray-800">{{ item.date }}</span>
                                                    <span class="text-gray-600">{{ item.note || 'Daily Up Sale Bonus' }}</span>
                                                </div>
                                                <div class="flex items-center gap-4">
                                                    <span class="font-black text-emerald-700 text-sm">+ Tk {{ item.amount }}</span>
                                                    <button type="button" @click="removeUpsaleEntry(index)" class="text-red-500 hover:text-red-700 font-bold">✕ Remove</button>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 pt-1">
                                            <input type="date" v-model="newUpsale.date" class="w-full rounded-lg border-gray-300 text-xs">
                                            <input type="number" v-model.number="newUpsale.amount" placeholder="Upsell Amount (Tk)" class="w-full rounded-lg border-gray-300 text-xs font-bold">
                                            <input type="text" v-model="newUpsale.note" placeholder="Note (e.g. 5 Orders Upsell)" class="w-full rounded-lg border-gray-300 text-xs">
                                            <button type="button" @click="addUpsaleEntry" class="w-full py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-lg shadow-sm transition">
                                                + Add Up Sale Bonus
                                            </button>
                                        </div>
                                    </div>

                                    <!-- 3B. Normal / Mistake Fine Tracker (Variable Fines outside Attendance) -->
                                    <div class="bg-white p-4 rounded-xl border border-amber-200 space-y-3">
                                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 border-b border-gray-100 pb-2">
                                            <div>
                                                <h5 class="font-bold text-amber-700 text-sm">3B. Normal / Mistake Fine Tracker (Variable Fines)</h5>
                                                <p class="text-xs text-gray-500">Add fines for any work mistakes or rule violations (separate from Attendance/Late fine).</p>
                                            </div>
                                            <div class="text-right">
                                                <span class="text-xs font-bold text-gray-500 uppercase">Total Normal Fine: </span>
                                                <span class="text-lg font-black text-amber-600">Tk {{ payrollForm.normal_fine }}</span>
                                            </div>
                                        </div>

                                        <div v-if="payrollForm.fine_logs && payrollForm.fine_logs.length > 0" class="space-y-1.5 max-h-40 overflow-y-auto pr-1">
                                            <div 
                                                v-for="(item, index) in payrollForm.fine_logs" 
                                                :key="index"
                                                class="flex justify-between items-center bg-amber-50/70 px-3 py-2 rounded-lg border border-amber-100 text-xs"
                                            >
                                                <div class="flex items-center gap-3">
                                                    <span class="px-2 py-0.5 bg-amber-200 text-amber-800 font-bold rounded">#{{ index + 1 }}</span>
                                                    <span class="font-bold text-gray-800">{{ item.date }}</span>
                                                    <span class="text-gray-600">{{ item.note || 'Mistake Fine' }}</span>
                                                </div>
                                                <div class="flex items-center gap-4">
                                                    <span class="font-black text-red-600 text-sm">- Tk {{ item.amount }}</span>
                                                    <button type="button" @click="removeFineEntry(index)" class="text-red-500 hover:text-red-700 font-bold">✕ Remove</button>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 pt-1">
                                            <input type="date" v-model="newFine.date" class="w-full rounded-lg border-gray-300 text-xs">
                                            <input type="number" v-model.number="newFine.amount" placeholder="Fine Amount (Tk)" class="w-full rounded-lg border-gray-300 text-xs font-bold">
                                            <input type="text" v-model="newFine.note" placeholder="Reason (e.g. Wrong Order Entry)" class="w-full rounded-lg border-gray-300 text-xs">
                                            <button type="button" @click="addFineEntry" class="w-full py-2 bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs rounded-lg shadow-sm transition">
                                                + Add Mistake Fine
                                            </button>
                                        </div>
                                    </div>

                                    <!-- 3C. Multiple Advance Salary Tracker -->
                                    <div class="bg-white p-4 rounded-xl border border-red-200 space-y-3">
                                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 border-b border-gray-100 pb-2">
                                            <div>
                                                <h5 class="font-bold text-red-700 text-sm">3C. Advance Salary Tracker (Multiple Installments)</h5>
                                                <p class="text-xs text-gray-500">Add 1st, 2nd, or 3rd advance salary taken during the month.</p>
                                            </div>
                                            <div class="text-right">
                                                <span class="text-xs font-bold text-gray-500 uppercase">Total Advance: </span>
                                                <span class="text-lg font-black text-red-600">Tk {{ payrollForm.advance_salary }}</span>
                                            </div>
                                        </div>

                                        <div v-if="payrollForm.advance_logs && payrollForm.advance_logs.length > 0" class="space-y-1.5 max-h-40 overflow-y-auto pr-1">
                                            <div 
                                                v-for="(item, index) in payrollForm.advance_logs" 
                                                :key="index"
                                                class="flex justify-between items-center bg-red-50/70 px-3 py-2 rounded-lg border border-red-100 text-xs"
                                            >
                                                <div class="flex items-center gap-3">
                                                    <span class="px-2 py-0.5 bg-red-200 text-red-800 font-bold rounded">#{{ index + 1 }}</span>
                                                    <span class="font-bold text-gray-800">{{ item.date }}</span>
                                                    <span class="text-gray-600">{{ item.note || 'Advance Salary' }}</span>
                                                </div>
                                                <div class="flex items-center gap-4">
                                                    <span class="font-black text-red-700 text-sm">- Tk {{ item.amount }}</span>
                                                    <button type="button" @click="removeAdvanceEntry(index)" class="text-red-500 hover:text-red-700 font-bold">✕ Remove</button>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 pt-1">
                                            <input type="date" v-model="newAdvance.date" class="w-full rounded-lg border-gray-300 text-xs">
                                            <input type="number" v-model.number="newAdvance.amount" placeholder="Advance Amount (Tk)" class="w-full rounded-lg border-gray-300 text-xs font-bold">
                                            <input type="text" v-model="newAdvance.note" placeholder="Note (e.g. 2nd Installment)" class="w-full rounded-lg border-gray-300 text-xs">
                                            <button type="button" @click="addAdvanceEntry" class="w-full py-2 bg-red-600 hover:bg-red-700 text-white font-bold text-xs rounded-lg shadow-sm transition">
                                                + Add Advance Installment
                                            </button>
                                        </div>
                                    </div>

                                </div>

                            </div>

                            <!-- 🟢 Printable Payslip Preview (Exact BuzzBlu PDF Layout) -->
                            <div id="printable-payslip" class="bg-white border border-gray-300 p-8 shadow-sm text-gray-900 max-w-4xl mx-auto">
                                
                                <!-- Company Header -->
                                <div class="flex justify-between items-start border-b-2 border-gray-800 pb-4 mb-6">
                                    <div>
                                        <h1 class="text-3xl font-black tracking-tight text-gray-900 uppercase">BUZZBLU</h1>
                                        <p class="text-sm font-bold text-gray-700 mt-1">BuzzBlu.com</p>
                                        <p class="text-xs text-gray-600">454 Noyapara Dania, Jatrabari Dhaka-1238</p>
                                        <p class="text-xs text-gray-600">E-mail: hr.buzzblu@gmail.com</p>
                                    </div>
                                    <div class="text-right">
                                        <h2 class="text-2xl font-black text-gray-800 uppercase tracking-widest">PAYSLIP</h2>
                                        <div class="mt-2 inline-block bg-gray-100 border border-gray-300 px-4 py-2 rounded">
                                            <p class="text-xs font-bold text-gray-500 uppercase">Net Pay</p>
                                            <p class="text-xl font-black text-gray-900">Tk{{ computedNetPay.toLocaleString() }}</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Employee Details Section -->
                                <div class="mb-6">
                                    <div class="bg-gray-800 text-white text-xs font-bold uppercase px-3 py-1.5 mb-2">
                                        Employee Details
                                    </div>
                                    <div class="grid grid-cols-2 gap-6 text-xs">
                                        <table class="w-full border-collapse border border-gray-300">
                                            <tbody>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-bold bg-gray-50 w-2/5 border-r border-gray-300">Employee Name:</td>
                                                    <td class="p-2 font-semibold">{{ employee.name }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-bold bg-gray-50 border-r border-gray-300">Employee ID:</td>
                                                    <td class="p-2">{{ employee.emp_id || `#EMP-${employee.id}` }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-bold bg-gray-50 border-r border-gray-300">E-mail ID:</td>
                                                    <td class="p-2">{{ employee.email }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-bold bg-gray-50 border-r border-gray-300">Contact No:</td>
                                                    <td class="p-2">{{ employee.phone || candidateData?.phone || '' }}</td>
                                                </tr>
                                                <tr>
                                                    <td class="p-2 font-bold bg-gray-50 border-r border-gray-300">Payment Address:</td>
                                                    <td class="p-2 font-semibold">{{ payrollForm.payment_address }}</td>
                                                </tr>
                                            </tbody>
                                        </table>

                                        <table class="w-full border-collapse border border-gray-300">
                                            <tbody>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-bold bg-gray-50 w-2/5 border-r border-gray-300">Department:</td>
                                                    <td class="p-2 font-semibold">{{ employee.department || 'LensLumino' }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-bold bg-gray-50 border-r border-gray-300">Designation:</td>
                                                    <td class="p-2">{{ employee.designation || candidateData?.position || 'Executive' }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-bold bg-gray-50 border-r border-gray-300">Salary Month:</td>
                                                    <td class="p-2 font-semibold">{{ payroll?.month_only || payroll?.month_name }}</td>
                                                </tr>
                                                <tr>
                                                    <td class="p-2 font-bold bg-gray-50 border-r border-gray-300">Basic Salary:</td>
                                                    <td class="p-2 font-bold">{{ employee.basic_salary || 0 }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- Main Breakdown & Attendance Side-by-Side Table -->
                                <div class="grid grid-cols-12 gap-6 text-xs">
                                    
                                    <!-- Left: Salary & Deductions Table (7 Cols) -->
                                    <div class="col-span-7">
                                        <table class="w-full border-collapse border border-gray-300">
                                            <thead>
                                                <tr class="bg-gray-800 text-white uppercase">
                                                    <th class="p-2 text-left border-r border-gray-600">DEDUCTIONS</th>
                                                    <th class="p-2 text-right">AMOUNT</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-medium border-r border-gray-300">Received Basic Salary</td>
                                                    <td class="p-2 text-right font-semibold">Tk{{ payrollForm.received_basic_salary.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-medium border-r border-gray-300">Attendance Bonus</td>
                                                    <td class="p-2 text-right font-semibold">Tk{{ payrollForm.attendance_bonus.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-medium border-r border-gray-300">Overtime</td>
                                                    <td class="p-2 text-right font-semibold">Tk{{ payrollForm.overtime.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-medium border-r border-gray-300">Eid Bonus</td>
                                                    <td class="p-2 text-right font-semibold">Tk{{ payrollForm.eid_bonus.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-medium border-r border-gray-300">Baby care Bonus</td>
                                                    <td class="p-2 text-right font-semibold">Tk{{ payrollForm.baby_care_bonus.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-medium border-r border-gray-300">Pre-Payment</td>
                                                    <td class="p-2 text-right font-semibold">Tk{{ payrollForm.pre_payment.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-medium border-r border-gray-300">Up Sale Payment</td>
                                                    <td class="p-2 text-right font-semibold">Tk{{ payrollForm.upsale_payment.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-medium border-r border-gray-300">Training Payment</td>
                                                    <td class="p-2 text-right font-semibold">Tk{{ payrollForm.training_payment.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-medium border-r border-gray-300">Internship Payment</td>
                                                    <td class="p-2 text-right font-semibold">Tk{{ payrollForm.internship_payment.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-medium border-r border-gray-300">Absent Fine</td>
                                                    <td class="p-2 text-right font-semibold text-red-600">Tk{{ payrollForm.absent_fine.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-medium border-r border-gray-300">Normal Fine</td>
                                                    <td class="p-2 text-right font-semibold text-red-600">Tk{{ payrollForm.normal_fine.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-medium border-r border-gray-300">Advance Salary</td>
                                                    <td class="p-2 text-right font-semibold text-red-600">Tk{{ payrollForm.advance_salary.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="bg-gray-100 font-black text-sm">
                                                    <td class="p-2.5 border-r border-gray-300">To Pay</td>
                                                    <td class="p-2.5 text-right">Tk{{ computedNetPay.toLocaleString() }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>

                                    <!-- Right: Attendance Quantity Table (5 Cols) -->
                                    <div class="col-span-5">
                                        <table class="w-full border-collapse border border-gray-300">
                                            <thead>
                                                <tr class="bg-gray-800 text-white uppercase">
                                                    <th class="p-2 text-left border-r border-gray-600">Attendance</th>
                                                    <th class="p-2 text-right">Quantity</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-medium border-r border-gray-300">Active Days</td>
                                                    <td class="p-2 text-right font-bold">{{ payrollForm.active_days }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-medium border-r border-gray-300">Late Days</td>
                                                    <td class="p-2 text-right font-bold">{{ payrollForm.late_days }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-medium border-r border-gray-300">Leave Days</td>
                                                    <td class="p-2 text-right font-bold">{{ payrollForm.leave_days }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-medium border-r border-gray-300">Leave Days Hold</td>
                                                    <td class="p-2 text-right font-bold">{{ payrollForm.leave_days_hold }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-medium border-r border-gray-300">Absent</td>
                                                    <td class="p-2 text-right font-bold">{{ payrollForm.absent_days }}</td>
                                                </tr>
                                                <tr>
                                                    <td class="p-2 font-medium border-r border-gray-300">Day Count</td>
                                                    <td class="p-2 text-right font-bold">{{ payrollForm.day_count }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- Signatures Footer -->
                                <div class="mt-16 pt-6 flex justify-between items-center text-xs font-bold text-gray-700">
                                    <div class="border-t border-gray-400 pt-2 w-44 text-center">
                                        Employee Signature:
                                    </div>
                                    <div class="border-t border-gray-400 pt-2 w-44 text-center">
                                        Employer Signature:
                                    </div>
                                </div>

                            </div>

                        </div>

                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { swalConfirm, swalSuccess, swalError, swalWarning } from '@/utils/swal';
import { formatTime12h, formatMinutesShort } from '@/utils/time';

const props = defineProps({
    employee: Object,
    employeeShift: { type: Object, default: null },
    shifts: { type: Array, default: () => [] },
    candidateData: Object,
    questions: { type: Array, default: () => [] },
    attendances: Array,
    attSummary: Object,
    todayAttendance: { type: Object, default: null },
    filterDate: String,
    payroll: Object,
});

// 🟢 IQ Assessment Logic (Funnel Q&A vs Manual PDF Upload)
const iqAnswersList = computed(() => {
    if (!props.candidateData || !props.candidateData.assessment || !props.candidateData.assessment.answers) {
        return [];
    }

    let rawAnswers = props.candidateData.assessment.answers;
    let parsedAnswers = typeof rawAnswers === 'string' ? JSON.parse(rawAnswers) : rawAnswers;

    if (!parsedAnswers || Object.keys(parsedAnswers).length === 0) {
        return [];
    }

    const candidatePos = props.candidateData.position || props.employee?.designation;

    const filteredQuestions = (props.questions || []).filter(q => {
        return q.category === 'iq' && (q.is_global || q.department === 'All' || q.department === candidatePos);
    });

    return filteredQuestions.map(q => ({
        question: q.question_text || q.title || 'Unknown Question',
        answer: parsedAnswers ? parsedAnswers[q.id] : null
    }));
});

// ফানেল থেকে আসা ক্যান্ডিডেটের IQ উত্তর আছে কি না চেক করা
const hasFunnelIqData = computed(() => {
    return iqAnswersList.value.length > 0 && iqAnswersList.value.some(item => item.answer !== null && item.answer !== undefined);
});

// ম্যানুয়াল এমপ্লয়ির জন্য IQ PDF Upload Form
const iqPdfForm = useForm({
    iq_pdf: null,
});

const handleIqFileChange = (e) => {
    iqPdfForm.iq_pdf = e.target.files[0] || null;
};

const submitIqPdf = () => {
    if (!iqPdfForm.iq_pdf) {
        swalWarning('Please select a PDF file first.');
        return;
    }

    iqPdfForm.post(`/employees/${props.employee.id}/upload-iq-pdf`, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            iqPdfForm.reset();
            swalSuccess('IQ Test Result PDF uploaded successfully!');
        },
        onError: (errors) => {
            console.error(errors);
            swalError('Failed to upload PDF. Make sure it is a valid PDF under 5MB.');
        }
    });
};

// 1. Profile Update Form State
const profileForm = useForm({
    name: props.employee.name || '',
    phone: props.employee.phone || '',
    basic_salary: props.employee.basic_salary || '',
    shift_id: props.employee.shift_id || props.employeeShift?.id || props.shifts?.[0]?.id || '',
    shift_type: props.employee.shift_type || 'morning',
});

const updateEmployeeProfile = () => {
    profileForm.put(`/employees/${props.employee.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            swalSuccess('Employee Profile, Salary & Shift Updated Successfully!');
            recalculateFromRules();
        },
        onError: (errors) => {
            console.error(errors);
            swalError('Failed to update. Please check the fields.');
        }
    });
};

// 2. Tab State Management
const activeTab = ref('personal');

const tabs = [
    { id: 'personal', name: 'Personal Info', icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />' },
    { id: 'documents', name: 'Documents', icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />' },
    { id: 'attendance', name: 'Attendance', icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />' },
    { id: 'payroll', name: 'Payroll', icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />' },
];

// 3. Terminate Logic
const confirmTerminate = async () => {
    const confirmed = await swalConfirm({
        title: 'Delete Permanently?',
        text: `Are you absolutely sure you want to terminate ${props.employee.name}? This action cannot be undone.`,
        confirmButtonText: 'Yes, Delete',
        confirmButtonColor: '#dc2626',
        icon: 'error',
    });
    if (confirmed) {
        router.delete(`/employees/${props.employee.id}/terminate`);
    }
};

// 4. Date & Duration Formatter
const formatDate = (dateString) => {
    const options = { year: 'numeric', month: 'long', day: 'numeric' };
    return new Date(dateString).toLocaleDateString('en-US', options);
};

const formatDuration = (minutes) => {
    const m = Math.round(Number(minutes || 0));
    if (!m) return '--';
    const hrs = Math.floor(m / 60);
    const rem = m % 60;
    if (hrs && rem) return `${hrs}h ${rem}m`;
    if (hrs) return `${hrs}h`;
    return `${rem}m`;
};

// Live Biometric Attendance Auto-Sync (every 5 seconds)
const isLiveAttendanceSync = ref(true);
let attendanceSyncTimer = null;

onMounted(() => {
    attendanceSyncTimer = setInterval(() => {
        if (!isLiveAttendanceSync.value || document.hidden) return;
        const reloadProps = ['attendances', 'attSummary', 'todayAttendance'];
        if (!payrollForm.isDirty && !props.payroll?.is_saved) {
            reloadProps.push('payroll');
        }
        router.reload({
            only: reloadProps,
            preserveScroll: true,
            preserveState: true,
        });
    }, 5000);
});

onUnmounted(() => {
    if (attendanceSyncTimer) clearInterval(attendanceSyncTimer);
});

// 5. Month Filter Logic (Attendance & Payroll উভয় ট্যাবে কাজ করবে)
const selectedMonthYear = ref(props.filterDate);

const getDaysInMonth = (monthYearStr) => {
    if (monthYearStr && /^\d{4}-\d{2}$/.test(monthYearStr)) {
        const [y, m] = monthYearStr.split('-').map(Number);
        return new Date(y, m, 0).getDate();
    }
    const now = new Date();
    return new Date(now.getFullYear(), now.getMonth() + 1, 0).getDate();
};

const applyFilter = () => {
    router.get(`/employees/${props.employee.id}`, { 
        month_year: selectedMonthYear.value 
    }, {
        preserveState: true,
        preserveScroll: true
    });
};

// 6. Dynamic Payroll Form State
const payrollForm = useForm({
    month_year: props.payroll?.month_year || props.filterDate,
    day_count: props.payroll?.day_count ?? getDaysInMonth(props.filterDate),
    active_days: props.payroll?.active_days ?? 0,
    late_days: props.payroll?.late_days ?? 0,
    leave_days: props.payroll?.leave_days ?? 0,
    leave_days_hold: props.payroll?.leave_days_hold ?? 0,
    absent_days: props.payroll?.absent_days ?? 0,
    training_days: props.payroll?.training_days ?? 0,
    internship_days: props.payroll?.internship_days ?? 0,
    internship_percent: props.payroll?.internship_percent ?? 80,
    basic_salary: Number(props.employee?.basic_salary) || 0,
    received_basic_salary: props.payroll?.received_basic_salary ?? 0,
    attendance_bonus: props.payroll?.attendance_bonus ?? 0,
    overtime: props.payroll?.overtime ?? 0,
    eid_bonus: props.payroll?.eid_bonus ?? 0,
    baby_care_bonus: props.payroll?.baby_care_bonus ?? 0,
    upsale_payment: props.payroll?.upsale_payment ?? 0,
    training_payment: props.payroll?.training_payment ?? 0,
    internship_payment: props.payroll?.internship_payment ?? 0,
    pre_payment: props.payroll?.pre_payment ?? 0,
    absent_fine: props.payroll?.absent_fine ?? 0,
    normal_fine: props.payroll?.normal_fine ?? 0,
    advance_salary: props.payroll?.advance_salary ?? 0,
    upsale_logs: Array.isArray(props.payroll?.upsale_logs) ? [...props.payroll.upsale_logs] : [],
    fine_logs: Array.isArray(props.payroll?.fine_logs) ? [...props.payroll.fine_logs] : [],
    advance_logs: Array.isArray(props.payroll?.advance_logs) ? [...props.payroll.advance_logs] : [],
    payment_address: props.payroll?.payment_address || 'Cash',
    net_salary: props.payroll?.net_salary ?? 0,
});

// মাস ফিল্টার পরিবর্তন হলে ফর্মের ডাটা আপডেট হবে
watch(() => props.payroll, (newVal) => {
    if (newVal) {
        Object.keys(newVal).forEach(key => {
            if (key in payrollForm) {
                if (['upsale_logs', 'fine_logs', 'advance_logs'].includes(key)) {
                    payrollForm[key] = Array.isArray(newVal[key]) ? [...newVal[key]] : [];
                } else {
                    payrollForm[key] = newVal[key];
                }
            }
        });
        payrollForm.basic_salary = Number(props.employee?.basic_salary) || 0;
    }
}, { deep: true });

// 🟢 Live Net Pay Calculation
const computedNetPay = computed(() => {
    const totalEarnings = 
        (Number(payrollForm.received_basic_salary) || 0) +
        (Number(payrollForm.attendance_bonus) || 0) +
        (Number(payrollForm.overtime) || 0) +
        (Number(payrollForm.eid_bonus) || 0) +
        (Number(payrollForm.baby_care_bonus) || 0) +
        (Number(payrollForm.upsale_payment) || 0) +
        (Number(payrollForm.training_payment) || 0) +
        (Number(payrollForm.internship_payment) || 0);

    const totalDeductions = 
        (Number(payrollForm.pre_payment) || 0) +
        (Number(payrollForm.absent_fine) || 0) +
        (Number(payrollForm.normal_fine) || 0) +
        (Number(payrollForm.advance_salary) || 0);

    return Math.max(0, Math.round(totalEarnings - totalDeductions));
});

// 🟢 Save or Update Monthly Payslip
const savePayrollData = (showAlert = true) => {
    payrollForm.month_year = selectedMonthYear.value;
    payrollForm.basic_salary = Number(props.employee?.basic_salary) || 0;
    payrollForm.net_salary = computedNetPay.value;

    payrollForm.post(`/employees/${props.employee.id}/save-payroll`, {
        preserveScroll: true,
        onSuccess: () => {
            if (showAlert !== false) {
                swalSuccess(`Payslip for ${selectedMonthYear.value} saved & updated successfully!`);
            }
        },
        onError: (errors) => {
            console.error('Payroll Save Errors:', errors);
            swalError('Failed to save payslip. Please check the fields.');
        }
    });
};

// 🟢 3A. Variable Up Sale Bonus Tracker Logic
const newUpsale = ref({
    date: new Date().toISOString().slice(0, 10),
    amount: '',
    note: '',
});

const addUpsaleEntry = () => {
    const amount = Number(newUpsale.value.amount);
    if (!amount || amount <= 0) {
        swalWarning('Please enter a valid Up Sale bonus amount.');
        return;
    }
    payrollForm.upsale_logs.push({
        date: newUpsale.value.date || new Date().toISOString().slice(0, 10),
        amount: amount,
        note: newUpsale.value.note || `Upsell #${payrollForm.upsale_logs.length + 1}`,
    });
    payrollForm.upsale_payment = payrollForm.upsale_logs.reduce((sum, item) => sum + Number(item.amount), 0);
    newUpsale.value.amount = '';
    newUpsale.value.note = '';

    savePayrollData(false);
};

const removeUpsaleEntry = (index) => {
    payrollForm.upsale_logs.splice(index, 1);
    payrollForm.upsale_payment = payrollForm.upsale_logs.reduce((sum, item) => sum + Number(item.amount), 0);
    savePayrollData(false);
};

// 🟢 3B. Variable Normal / Mistake Fine Tracker Logic
const newFine = ref({
    date: new Date().toISOString().slice(0, 10),
    amount: '',
    note: '',
});

const addFineEntry = () => {
    const amount = Number(newFine.value.amount);
    if (!amount || amount <= 0) {
        swalWarning('Please enter a valid fine amount.');
        return;
    }
    payrollForm.fine_logs.push({
        date: newFine.value.date || new Date().toISOString().slice(0, 10),
        amount: amount,
        note: newFine.value.note || `Mistake Fine #${payrollForm.fine_logs.length + 1}`,
    });
    payrollForm.normal_fine = payrollForm.fine_logs.reduce((sum, item) => sum + Number(item.amount), 0);
    newFine.value.amount = '';
    newFine.value.note = '';

    savePayrollData(false);
};

const removeFineEntry = (index) => {
    payrollForm.fine_logs.splice(index, 1);
    payrollForm.normal_fine = payrollForm.fine_logs.reduce((sum, item) => sum + Number(item.amount), 0);
    savePayrollData(false);
};

// 🟢 3C. Multiple Advance Salary Tracker Logic
const newAdvance = ref({
    date: new Date().toISOString().slice(0, 10),
    amount: '',
    note: '',
});

const addAdvanceEntry = () => {
    const amount = Number(newAdvance.value.amount);
    if (!amount || amount <= 0) {
        swalWarning('Please enter a valid advance amount.');
        return;
    }
    payrollForm.advance_logs.push({
        date: newAdvance.value.date || new Date().toISOString().slice(0, 10),
        amount: amount,
        note: newAdvance.value.note || `Installment #${payrollForm.advance_logs.length + 1}`,
    });
    payrollForm.advance_salary = payrollForm.advance_logs.reduce((sum, item) => sum + Number(item.amount), 0);
    newAdvance.value.amount = '';
    newAdvance.value.note = '';

    savePayrollData(false);
};

const removeAdvanceEntry = (index) => {
    payrollForm.advance_logs.splice(index, 1);
    payrollForm.advance_salary = payrollForm.advance_logs.reduce((sum, item) => sum + Number(item.amount), 0);
    savePayrollData(false);
};

// 🟢 Auto Recalculate Function (Dynamic 28/29/30/31 Calendar Days)
const recalculateFromRules = () => {
    const basic = Number(props.employee?.basic_salary) || 0;
    payrollForm.basic_salary = basic;

    const dayCount = Number(payrollForm.day_count) || getDaysInMonth(selectedMonthYear.value);
    const perDay = dayCount > 0 ? (basic / dayCount) : 0;

    const activeDays = Number(payrollForm.active_days) || 0;
    const trainingDays = Number(payrollForm.training_days) || 0;
    const internDays = Number(payrollForm.internship_days) || 0;
    const internPercent = Number(payrollForm.internship_percent) || 100;
    const leaveDays = Number(payrollForm.leave_days) || 0;
    const lateDays = Number(payrollForm.late_days) || 0;

    payrollForm.training_payment = trainingDays > 0 ? 1000 : 0;

    const internPerDay = perDay * (internPercent / 100);
    payrollForm.internship_payment = Math.floor(internDays * internPerDay + 0.0001);

    const regularDays = Math.max(0, activeDays - trainingDays - internDays);
    payrollForm.received_basic_salary = (regularDays >= dayCount && trainingDays === 0 && internDays === 0)
        ? Math.round(basic)
        : Math.floor(regularDays * perDay + 0.0001);

    const allowedLeaves = 4;
    const fullBonusDays = Math.max(1, dayCount - allowedLeaves);
    payrollForm.attendance_bonus = activeDays >= fullBonusDays 
        ? 2000 
        : Math.round((2000 / dayCount) * activeDays);

    const unusedLeaves = Math.max(0, allowedLeaves - leaveDays);
    payrollForm.overtime = activeDays >= 15 ? Math.floor(unusedLeaves * perDay + 0.0001) : 0;

    let latePenaltyDays = 0;
    if (lateDays > 3) {
        latePenaltyDays = Math.ceil((lateDays - 3) / 3);
    }
    const extraLeaves = Math.max(0, leaveDays - allowedLeaves);
    payrollForm.absent_fine = Math.round((latePenaltyDays + extraLeaves) * perDay);
};

// 7. Print Payslip Function
const printPaySlip = () => {
    const printContent = document.getElementById('printable-payslip').innerHTML;
    const originalContent = document.body.innerHTML;

    document.body.innerHTML = printContent;
    window.print();
    document.body.innerHTML = originalContent;
    window.location.reload();
};
</script>

<style scoped>
/* Custom Scrollbar for Tables & Tabs */
.custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

/* Hide scrollbar for Tabs on mobile but keep functionality */
.no-scrollbar::-webkit-scrollbar { display: none; }
.no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

/* Smooth fade in animation for tabs */
.animate-fade-in {
    animation: fadeIn 0.3s ease-in-out;
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(5px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>