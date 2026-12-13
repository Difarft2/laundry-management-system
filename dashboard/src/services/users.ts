import { http } from './http'
import type {
  AuthUser,
  CreateUserPayload,
  MessageResponse,
  PaginatedUsers,
  ResetUserPasswordPayload,
  UpdateUserPayload,
  UpdateUserStatusResponse,
  UserStatus,
  UsersQuery,
} from '@/types/auth'

export const usersApi = {
  async list(query: UsersQuery = {}): Promise<PaginatedUsers> {
    const { data } = await http.get<PaginatedUsers>('/users', {
      params: {
        search: query.search || undefined,
        role: query.role || undefined,
        page: query.page && query.page > 1 ? query.page : undefined,
      },
    })
    return data
  },

  async show(id: number): Promise<AuthUser> {
    const { data } = await http.get<{ data: AuthUser }>(`/users/${id}`)
    return data.data
  },

  async create(payload: CreateUserPayload): Promise<AuthUser> {
    const { data } = await http.post<{ data: AuthUser }>('/users', payload)
    return data.data
  },

  async update(id: number, payload: UpdateUserPayload): Promise<AuthUser> {
    const { data } = await http.put<{ data: AuthUser }>(`/users/${id}`, payload)
    return data.data
  },

  /**
   * Menambah role secara akumulatif. Role lain yang dimiliki target tidak
   * dihapus. Admin tidak pernah boleh menambahkan role admin.
   */
  async addRoles(id: number, roles: string[]): Promise<AuthUser> {
    const { data } = await http.post<{ data: AuthUser }>(`/users/${id}/roles`, { roles })
    return data.data
  },

  /**
   * Mencabut satu role. Role lain yang dimiliki target tidak dihapus.
   */
  async removeRole(id: number, role: string): Promise<AuthUser> {
    const { data } = await http.delete<{ data: AuthUser }>(`/users/${id}/roles/${role}`)
    return data.data
  },

  async resetPassword(id: number, payload: ResetUserPasswordPayload): Promise<MessageResponse> {
    const { data } = await http.put<MessageResponse>(`/users/${id}/reset-password`, payload)
    return data
  },

  async remove(id: number): Promise<MessageResponse> {
    const { data } = await http.delete<MessageResponse>(`/users/${id}`)
    return data
  },

  async approve(id: number): Promise<AuthUser> {
    const { data } = await http.patch<{ data: AuthUser }>(`/users/${id}/approve`)
    return data.data
  },

  async updateStatus(id: number, status: UserStatus): Promise<UpdateUserStatusResponse> {
    const { data } = await http.patch<UpdateUserStatusResponse>(`/users/${id}/status`, { status })
    return data
  },

  updateRoles: async (id: number, payload: { roles: string[] }) => {
    const response = await http.put(`/users/${id}/roles`, payload)
    return response.data
  },
}
