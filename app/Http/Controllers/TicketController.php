<?php

namespace App\Http\Controllers;

use App\Http\Requests\TicketReplyStoreRequest;
use App\Http\Requests\TicktetStoreRequest;
use App\Http\Resources\TicketReplyResource;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Models\TicketReply;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        try {
            $query = Ticket::query();
        $query->orderBy('created_at', 'desc');

        if($request->search){
            $query->where('code', 'like', '%'.$request->search.'%')
            ->orwhere('title', 'like', '%'.$request->search.'%');
        }

        if($request->status){
            $query->where('status', $request->status);
        }

        if($request->priority){
            $query->where('priority', $request->priority);
        }

        if(auth()->user()->role == 'user'){
            $query->where('user_id', auth()->user()->id);
        }

        $tickets = $query->get();

        return response()->json([
            'message' => 'List Tiket',
            'data' => TicketResource::collection($tickets)
        ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Terjadi Kesalahan saat menyimpan tiket',
                'data' => null,
            ], 500);
        }
    }


    public function show ($code ){
        try {
            $ticket = Ticket::where('code',$code)->first();

            if(!$ticket){
                return response()->json([
                    'message' => 'Tiket tidak ditemukan',
                ], 404);
            }

            if (auth()->user()->role == 'user' && $ticket->user_id != auth()->user()->id){
                return response()->json([
                    'message' => 'Anda tidak memiliki akses ke tiket ini',
                ], 403);
            }

            return response()->json([
                'message' => 'Detail Tiket',
                'data' => new TicketResource($ticket)
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Terjadi Kesalahan saat mencari tiket',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function store(TicktetStoreRequest $request)
    {
        $data = $request->validated();

        DB::beginTransaction();

        try {
            $ticket = new Ticket();
            $ticket->user_id = auth()->user()->id;
            $ticket->code = 'TIC-' . rand(100000, 999999);
            $ticket->title = $data['title'];
            $ticket->description = $data['description'];
            $ticket->priority = $data['priority'];
            $ticket->save();

            DB::commit();
            return response()->json([
                'message' => 'Tiket berhasil dibuat',
                'data' => new TicketResource($ticket)
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Terjadi Kesalahan saat menyimpan tiket',
                'data' => null,
            ], 500);
        }


    }

    public function storeReply(TicketReplyStoreRequest $request, $code)
    {
        $data = $request->validated();

        DB::beginTransaction();

        try {
            $ticket = Ticket::where('code',$code)->first();

            if(!$ticket){
                return response()->json([
                    'message' => 'Tiket tidak ditemukan',
                ], 404);
            }

            if (auth()->user()->role == 'user' && $ticket->user_id != auth()->user()->id){
                return response()->json([
                    'message' => 'Anda tidak memiliki akses ke tiket ini',
                ], 403);
            }

            $ticketreply =new TicketReply();
            $ticketreply->ticket_id = $ticket->id;
            $ticketreply->user_id = auth()->user()->id;
            $ticketreply->content = $data['content'];
            $ticketreply->save();


            if(auth()->user()->role == 'admin') {
                $ticket->status = $data['status'];
                if ($data['status'] == 'resolved') {
                    $ticket->completed_at = now();
                }
                $ticket->save();
            }

            DB::commit();
            return response()->json([
                'message' => 'Balasan berhasil ditambahkan',
                'data' => new TicketReplyResource($ticketreply)
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Terjadi Kesalahan saat menyimpan balasan',
                'data' => null,
            ], 500);
        }
    }
}
