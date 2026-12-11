import { http } from './http'
import type { DailyRecapData, EmployeeDashboardMetrics } from '@/types/employee'

export const employeeApi = {
  async getDashboardMetrics(): Promise<EmployeeDashboardMetrics> {
    const { data } = await http.get<{ success: boolean; data: EmployeeDashboardMetrics }>('/employee/dashboard')
    return data.data
  },

  async getDailyRecap(date?: string): Promise<DailyRecapData> {
    const { data } = await http.get<{ success: boolean; data: DailyRecapData }>('/employee/daily-recap', {
      params: { date: date || undefined },
    })
    return data.data
  },

  exportDailyRecap(date: string) {
    return http.get('/employee/daily-recap/export', {
      params: { date },
      responseType: 'blob',
    })
  },
}
