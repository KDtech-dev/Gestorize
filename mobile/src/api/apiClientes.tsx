import { getAxios } from "@configs/axios";
import { ArrayResponseType, ClienteType, ResponseType } from "@context/types";
import { clienteSchema } from "@schemas/ClienteSchema";
import { z } from "zod";

const getClientes = async (parametros?: Record<string, string | number>): Promise<ArrayResponseType<ClienteType>> => {
    const response = await getAxios().get("/clientes", { params: parametros });

    return response.data;
};

const getCliente = async (
    id: string | undefined
): Promise<ResponseType<ClienteType>> => {
    const response = await getAxios().get(`/clientes/${id}`);

    return response.data;
};

const createCliente = async (
    data: z.input<typeof clienteSchema>
): Promise<ResponseType<ClienteType>> => {
    const response = await getAxios().post("/clientes", data);

    return response.data;
};

const updateCliente = async (
    id: string,
    data: Partial<z.input<typeof clienteSchema>>
): Promise<ResponseType<ClienteType>> => {
    const response = await getAxios().put(`/clientes/${id}`, data);

    return response.data;
};

export const deleteCliente = async (
    id: string
): Promise<ResponseType<null>> => {
    const response = await getAxios().delete(`/clientes/${id}`);
    return response.data;
};

const updateClienteAvatar = async (
    id: string,
    uri: string
): Promise<ResponseType<ClienteType>> => {
    const formData = new FormData();

    formData.append("avatar", {
        uri,
        name: `avatar-${id}.jpg`,
        type: "image/jpeg",
    } as any);

    const response = await getAxios({
        contentType: "formData",
    }).post(
        `/clientes/${id}/imagem`,
        formData
    );

    return response.data;
};

const removeClienteAvatar = async (
    id: string): Promise<ResponseType<ClienteType>> => {
    const response = await getAxios().delete(`/clientes/${id}/imagem`);

    return response.data;
};


export {
    getClientes,
    getCliente,
    createCliente,
    updateCliente,
    updateClienteAvatar,
    removeClienteAvatar
};